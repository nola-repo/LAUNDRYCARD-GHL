<?php

namespace App\Http\Controllers;

use App\Mail\AdminAccessRequestReceivedMail;
use App\Mail\AdminAccessRequestReviewMail;
use App\Mail\AdminAccessRequestVerificationMail;
use App\Models\AdminAccessRequest;
use App\Models\User;
use App\Services\AdminAccessMailer;
use App\Services\AdminAccessNotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AdminAccessRequestController extends Controller
{
    public function create()
    {
        return view('auth.admin-access-request');
    }

    public function store(Request $http, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications)
    {
        $data = $http->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'reason' => ['nullable', 'string', 'max:600'],
            'company_website' => ['nullable', 'string', 'max:255'],
        ]);

        // A filled honeypot gets the same public response without creating or mailing a request.
        if (filled($data['company_website'] ?? null)) {
            return redirect()->route('admin-access.request-sent');
        }

        $email = Str::lower(trim($data['email']));
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->where('is_admin', true)->exists()) {
            return redirect()->route('admin-access.request-sent');
        }

        $existing = AdminAccessRequest::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('status', AdminAccessRequest::PENDING)
            ->first();

        // A verified request already in the queue is left untouched; the requester has already received a receipt.
        if ($existing?->email_verified_at) {
            return redirect()->route('admin-access.request-sent');
        }

        $isNewRequest = $existing === null;
        $token = Str::random(64);
        $accessRequest = $existing ?? new AdminAccessRequest;
        $accessRequest->fill([
            'name' => trim($data['name']),
            'email' => $email,
            'reason' => filled($data['reason'] ?? null) ? trim($data['reason']) : null,
            'status' => AdminAccessRequest::PENDING,
            'verification_token_hash' => hash('sha256', $token),
            'verification_expires_at' => now()->addHour(),
            'admin_notified_at' => null,
            'receipt_email_sent_at' => null,
        ])->save();

        if ($isNewRequest) {
            $notifications->notify(
                $accessRequest,
                'request_submitted',
                'New admin access request',
                "{$accessRequest->name} requested access. Their email still needs confirmation.",
            );
        }

        try {
            $mailer->send($email, new AdminAccessRequestVerificationMail($accessRequest, $token));
        } catch (Throwable $exception) {
            $notifications->notify(
                $accessRequest,
                'confirmation_email_failed',
                'Confirmation email needs attention',
                "LaundryCard could not send the confirmation email to {$accessRequest->email}.",
                'warning',
            );
            Log::warning('Admin access verification email delivery failed.', [
                'request_id' => $accessRequest->id,
                'exception' => $exception::class,
            ]);

            return back()->withInput($http->only('name', 'email', 'reason'))->withErrors([
                'delivery' => 'We could not send the confirmation email. Check the address or try again later.',
            ]);
        }

        return redirect()->route('admin-access.request-sent');
    }

    public function sent()
    {
        return view('auth.admin-access-waiting');
    }

    public function showVerification(string $token)
    {
        $accessRequest = $this->findVerificationRequest($token);

        return $this->privateView('auth.admin-access-confirm-email', [
            'accessRequest' => $accessRequest,
            'token' => $token,
            'invalid' => $accessRequest === null,
        ]);
    }

    public function confirmEmail(string $token, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications)
    {
        $newlyVerified = false;

        try {
            $accessRequest = DB::transaction(function () use ($token, &$newlyVerified) {
                $accessRequest = AdminAccessRequest::query()
                    ->where('verification_token_hash', hash('sha256', $token))
                    ->where('status', AdminAccessRequest::PENDING)
                    ->where('verification_expires_at', '>', now())
                    ->lockForUpdate()
                    ->firstOrFail();

                $newlyVerified = $accessRequest->email_verified_at === null;
                $accessRequest->email_verified_at ??= now();
                $accessRequest->save();

                return $accessRequest;
            });

            if ($newlyVerified) {
                $notifications->notify(
                    $accessRequest,
                    'request_verified',
                    'Request ready for review',
                    "{$accessRequest->name} confirmed their email and is waiting for your decision.",
                    'success',
                );
            }

            if (! $accessRequest->admin_notified_at) {
                try {
                    $mailer->notifyAdmins(new AdminAccessRequestReviewMail($accessRequest));
                    $accessRequest->forceFill(['admin_notified_at' => now()])->save();
                } catch (Throwable $exception) {
                    Log::warning('Super administrator review email delivery failed.', [
                        'request_id' => $accessRequest->id,
                        'exception' => $exception::class,
                    ]);
                    $notifications->notify(
                        $accessRequest,
                        'review_email_failed',
                        'Review email needs attention',
                        'The request is in your queue, but the review email could not be delivered. Open notifications to review it.',
                        'warning',
                    );
                }
            }

            if (! $accessRequest->receipt_email_sent_at) {
                $mailer->send($accessRequest->email, new AdminAccessRequestReceivedMail($accessRequest));
                $accessRequest->forceFill(['receipt_email_sent_at' => now()])->save();
            }

            $accessRequest->forceFill([
                'verification_token_hash' => null,
                'verification_expires_at' => null,
            ])->save();
        } catch (ModelNotFoundException) {
            return redirect()->route('admin-access.link-expired');
        } catch (Throwable $exception) {
            if (isset($accessRequest)) {
                $notifications->notify(
                    $accessRequest,
                    'receipt_email_failed',
                    'Applicant update email needs attention',
                    'The request was confirmed, but the applicant’s in-review email could not be delivered.',
                    'warning',
                );
            }
            Log::warning('Admin access request notification delivery failed.', [
                'request_id' => isset($accessRequest) ? $accessRequest->id : null,
                'exception' => $exception::class,
            ]);

            return back()->withErrors([
                'delivery' => 'Your email is confirmed, but we could not finish sending the request notifications. Try again shortly.',
            ]);
        }

        return redirect()->route('admin-access.in-review');
    }

    public function inReview()
    {
        return view('auth.admin-access-in-review');
    }

    public function linkExpired()
    {
        return view('auth.admin-access-link-expired');
    }

    private function findVerificationRequest(string $token): ?AdminAccessRequest
    {
        return AdminAccessRequest::query()
            ->where('verification_token_hash', hash('sha256', $token))
            ->where('status', AdminAccessRequest::PENDING)
            ->where('verification_expires_at', '>', now())
            ->first();
    }

    private function privateView(string $view, array $data)
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
