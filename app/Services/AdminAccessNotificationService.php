<?php

namespace App\Services;

use App\Models\AdminAccessRequest;
use App\Models\User;
use App\Notifications\AdminAccessActivityNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AdminAccessNotificationService
{
    public function notify(
        AdminAccessRequest $request,
        string $event,
        string $title,
        string $message,
        string $level = 'info',
    ): void {
        try {
            $email = Str::lower(trim((string) config('access.super_admin_email')));
            $superAdmin = User::query()
                ->where('is_admin', true)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if (! $superAdmin) {
                Log::warning('Super administrator notification recipient was not found.', [
                    'request_id' => $request->id,
                    'event' => $event,
                ]);

                return;
            }

            $superAdmin->notify(new AdminAccessActivityNotification(
                $event,
                (int) $request->id,
                $title,
                $message,
                $level,
            ));
        } catch (Throwable $exception) {
            Log::warning('Admin access activity notification could not be stored.', [
                'request_id' => $request->id,
                'event' => $event,
                'exception' => $exception::class,
            ]);
        }
    }
}
