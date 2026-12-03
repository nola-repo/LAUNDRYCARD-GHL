<?php

namespace App\Http\Controllers;

use App\Models\AdminAccessRequest;
use App\Models\User;
use App\Services\AdminAccessNotificationService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminAccessSetupController extends Controller
{
    public function show(string $token)
    {
        $accessRequest = $this->findSetupRequest($token);

        return response()->view('auth.admin-access-setup', [
            'accessRequest' => $accessRequest,
            'token' => $token,
            'invalid' => $accessRequest === null,
        ])->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function store(Request $http, string $token, AdminAccessNotificationService $notifications)
    {
        $data = $http->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        try {
            $accessRequest = DB::transaction(function () use ($token, $data) {
                $accessRequest = $this->findSetupRequest($token, lock: true);
                if (! $accessRequest) {
                    throw new ModelNotFoundException;
                }

                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [Str::lower($accessRequest->email)])
                    ->lockForUpdate()
                    ->first();

                if (! $user) {
                    $user = new User;
                    $user->name = $accessRequest->name;
                    $user->email = $accessRequest->email;
                } elseif ($user->is_admin) {
                    // A separately-created admin account keeps its existing password.
                    $data['password'] = $user->password;
                }

                if (! $user->is_admin || ! $user->exists) {
                    $user->password = $data['password'];
                }
                $user->email_verified_at ??= now();
                $user->is_admin = true;
                $user->save();

                $accessRequest->forceFill([
                    'account_activated_at' => now(),
                    'setup_token_hash' => null,
                    'setup_expires_at' => null,
                ])->save();

                return $accessRequest;
            });
        } catch (ModelNotFoundException) {
            return redirect()->route('admin-access.link-expired');
        }

        $notifications->notify(
            $accessRequest,
            'account_activated',
            'Admin account activated',
            "{$accessRequest->name} completed password setup and can now sign in.",
            'success',
        );

        return redirect()->route('admin-access.setup-complete');
    }

    public function complete()
    {
        return view('auth.admin-access-setup-complete');
    }

    private function findSetupRequest(string $token, bool $lock = false): ?AdminAccessRequest
    {
        $query = AdminAccessRequest::query()
            ->where('status', AdminAccessRequest::APPROVED)
            ->whereNull('account_activated_at')
            ->where('setup_token_hash', hash('sha256', $token))
            ->where('setup_expires_at', '>', now());

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
