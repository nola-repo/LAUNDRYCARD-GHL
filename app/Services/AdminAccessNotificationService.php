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
        $this->notifyActivity(
            $event,
            $title,
            $message,
            $level,
            (int) $request->id,
            'admin.access-requests.show',
            ['accessRequest' => $request->id],
        );
    }

    /** Store a private activity notification for the configured super administrator. */
    public function notifyActivity(
        string $event,
        string $title,
        string $message,
        string $level = 'info',
        ?int $requestId = null,
        ?string $routeName = null,
        array $routeParams = [],
        int $coalesceMinutes = 0,
    ): void {
        try {
            $email = Str::lower(trim((string) config('access.super_admin_email')));
            $superAdmin = User::query()
                ->where('is_admin', true)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if (! $superAdmin) {
                Log::warning('Super administrator notification recipient was not found.', [
                    'request_id' => $requestId,
                    'event' => $event,
                ]);

                return;
            }

            $activity = new AdminAccessActivityNotification(
                $event,
                $requestId,
                $title,
                $message,
                $level,
                $routeName,
                $routeParams,
            );

            if ($coalesceMinutes > 0) {
                $existing = $superAdmin->unreadNotifications()
                    ->where('created_at', '>=', now()->subMinutes($coalesceMinutes))
                    ->latest()
                    ->limit(50)
                    ->get()
                    ->first(static fn ($item) => data_get($item->data, 'event') === $event);

                if ($existing) {
                    $data = $activity->toDatabase($superAdmin);
                    $data['occurrences'] = (int) data_get($existing->data, 'occurrences', 1) + 1;

                    $existing->forceFill([
                        'data' => $data,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->save();

                    return;
                }
            }

            $superAdmin->notify($activity);
        } catch (Throwable $exception) {
            Log::warning('Admin access activity notification could not be stored.', [
                'request_id' => $requestId,
                'event' => $event,
                'exception' => $exception::class,
            ]);
        }
    }
}
