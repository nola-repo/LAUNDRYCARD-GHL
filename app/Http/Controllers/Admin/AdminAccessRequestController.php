<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminAccessRequestDecisionMail;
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
    public function index()
    {
        $pending = AdminAccessRequest::query()
            ->where('status', AdminAccessRequest::PENDING)
            ->whereNotNull('email_verified_at')
            ->latest()
            ->paginate(20, ['*'], 'pending_page');

        $recent = AdminAccessRequest::query()
            ->whereIn('status', [AdminAccessRequest::APPROVED, AdminAccessRequest::DECLINED])
            ->latest('reviewed_at')
            ->limit(12)
            ->get();

        return view('admin.access-requests.index', compact('pending', 'recent'));
    }

    public function show(AdminAccessRequest $accessRequest)
    {
        return view('admin.access-requests.show', compact('accessRequest'));
    }

    public function approve(AdminAccessRequest $accessRequest, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications)
    {
        try {
            DB::transaction(function () use ($accessRequest) {
                $request = AdminAccessRequest::query()->whereKey($accessRequest->id)->lockForUpdate()->firstOrFail();
                abort_unless($request->isAwaitingReview(), 409, 'This request is no longer awaiting review.');

                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [Str::lower($request->email)])
                    ->lockForUpdate()
                    ->first();

                if ($user) {
                    $user->is_admin = true;
                    $user->email_verified_at ??= now();
                    $user->save();
                    $request->account_activated_at = now();
                }

                $request->status = AdminAccessRequest::APPROVED;
                $request->reviewed_by = auth()->id();
                $request->reviewed_at = now();
                $request->decision_note = null;
                $request->decision_email_sent_at = null;
                $request->save();
            });
        } catch (ModelNotFoundException) {
            return back()->withErrors(['decision' => 'This request could not be found.']);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            return back()->withErrors(['decision' => $exception->getMessage()]);
        }

        $accessRequest->refresh();
        $notifications->notify(
            $accessRequest,
            'request_approved',
            'Access approved',
            "You approved {$accessRequest->name}'s administrator access request.",
            'success',
        );

        return $this->deliverDecision($accessRequest, $mailer, $notifications, AdminAccessRequest::APPROVED);
    }

    public function decline(Request $http, AdminAccessRequest $accessRequest, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications)
    {
        $data = $http->validate([
            'decision_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            DB::transaction(function () use ($accessRequest, $data) {
                $request = AdminAccessRequest::query()->whereKey($accessRequest->id)->lockForUpdate()->firstOrFail();
                abort_unless($request->isAwaitingReview(), 409, 'This request is no longer awaiting review.');

                $request->status = AdminAccessRequest::DECLINED;
                $request->reviewed_by = auth()->id();
                $request->reviewed_at = now();
                $request->decision_note = filled($data['decision_note'] ?? null) ? trim($data['decision_note']) : null;
                $request->setup_token_hash = null;
                $request->setup_expires_at = null;
                $request->decision_email_sent_at = null;
                $request->save();
            });
        } catch (ModelNotFoundException) {
            return back()->withErrors(['decision' => 'This request could not be found.']);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            return back()->withErrors(['decision' => $exception->getMessage()]);
        }

        $accessRequest->refresh();
        $notifications->notify(
            $accessRequest,
            'request_declined',
            'Access request declined',
            "You declined {$accessRequest->name}'s administrator access request.",
            'warning',
        );

        return $this->deliverDecision($accessRequest, $mailer, $notifications, AdminAccessRequest::DECLINED);
    }

    public function resendDecision(AdminAccessRequest $accessRequest, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications)
    {
        abort_if($accessRequest->status === AdminAccessRequest::PENDING, 409, 'Decide this request before sending a decision email.');

        return $this->deliverDecision($accessRequest, $mailer, $notifications, $accessRequest->status);
    }

    private function deliverDecision(AdminAccessRequest $accessRequest, AdminAccessMailer $mailer, AdminAccessNotificationService $notifications, string $decision)
    {
        $approved = $decision === AdminAccessRequest::APPROVED;
        $existingAccount = false;
        $setupUrl = null;

        if ($approved) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [Str::lower($accessRequest->email)])->first();
            $existingAccount = $user?->is_admin === true || $accessRequest->account_activated_at !== null;

            if (! $existingAccount) {
                $token = Str::random(64);
                $accessRequest->forceFill([
                    'setup_token_hash' => hash('sha256', $token),
                    'setup_expires_at' => now()->addDay(),
                ])->save();
                $setupUrl = route('admin-access.setup', ['token' => $token]);
            }
        }

        try {
            $mailer->send($accessRequest->email, new AdminAccessRequestDecisionMail(
                $accessRequest,
                $approved,
                $existingAccount,
                $setupUrl,
            ));
            $accessRequest->forceFill(['decision_email_sent_at' => now()])->save();

            return redirect()->route('admin.access-requests.show', $accessRequest)
                ->with('success', $approved ? 'Access approved and the applicant has been emailed.' : 'Request declined and the applicant has been emailed.');
        } catch (Throwable $exception) {
            $notifications->notify(
                $accessRequest,
                'decision_email_failed',
                'Decision email needs attention',
                "The decision for {$accessRequest->name} was saved, but the email could not be delivered.",
                'warning',
            );
            Log::warning('Admin access decision email delivery failed.', [
                'request_id' => $accessRequest->id,
                'exception' => $exception::class,
            ]);

            return redirect()->route('admin.access-requests.show', $accessRequest)
                ->with('warning', 'The decision was saved, but the email could not be delivered. Configure email delivery, then resend it here.');
        }
    }
}
