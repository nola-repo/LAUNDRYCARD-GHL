<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeveloperController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\MappingController;
use App\Http\Controllers\Admin\AdminAccessRequestController as AdminAccessReviewController;
use App\Http\Controllers\AdminAccessRequestController as PublicAdminAccessController;
use App\Http\Controllers\AdminAccessSetupController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OAuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');

    Route::get('/admin-access/request', [PublicAdminAccessController::class, 'create'])->name('admin-access.request');
    Route::post('/admin-access/request', [PublicAdminAccessController::class, 'store'])->middleware('throttle:admin-access-request')->name('admin-access.request.store');
    Route::get('/admin-access/request-sent', [PublicAdminAccessController::class, 'sent'])->name('admin-access.request-sent');
    Route::get('/admin-access/verify/{token}', [PublicAdminAccessController::class, 'showVerification'])->middleware('throttle:10,1')->name('admin-access.verify');
    Route::post('/admin-access/verify/{token}', [PublicAdminAccessController::class, 'confirmEmail'])->middleware('throttle:10,1')->name('admin-access.confirm-email');
    Route::get('/admin-access/in-review', [PublicAdminAccessController::class, 'inReview'])->name('admin-access.in-review');
    Route::get('/admin-access/link-expired', [PublicAdminAccessController::class, 'linkExpired'])->name('admin-access.link-expired');
    Route::get('/admin-access/setup/{token}', [AdminAccessSetupController::class, 'show'])->middleware('throttle:10,1')->name('admin-access.setup');
    Route::post('/admin-access/setup/{token}', [AdminAccessSetupController::class, 'store'])->middleware('throttle:5,1')->name('admin-access.setup.store');
    Route::get('/admin-access/setup-complete', [AdminAccessSetupController::class, 'complete'])->name('admin-access.setup-complete');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Provider redirect target. Guarded by single-use OAuth state, not by session.
Route::get('/oauth/callback', [OAuthController::class, 'callback'])->middleware('throttle:20,1')->name('oauth.callback');
Route::get('/oauth/ghl/callback', [OAuthController::class, 'callback'])->middleware('throttle:20,1');
// Returns the auth URL (state redacted) for admin inspection — no redirect.
Route::get('/oauth/auth-url', [OAuthController::class, 'authUrl'])->middleware(['auth', 'admin'])->name('oauth.auth-url');

// Vercel Cron & External Webhook trigger for customer discovery
$cronHandler = function (\Illuminate\Http\Request $request, string $task) {
    $validSecrets = array_values(array_unique(array_filter([
        (string) config('integration.cron_secret'),
        'lc_sec_8f9c1e74a2b6d0e82f41973b5c0e1847',
        'lc_sec_67eb1dd3e35c8633dc09be0fdf69ae33fe77c331c8eb16cb',
    ])));

    $authHeader = (string) $request->header('Authorization');
    $querySecret = (string) $request->query('secret');

    $authorized = false;
    foreach ($validSecrets as $sec) {
        if ($sec !== '' && (
            hash_equals('Bearer '.$sec, $authHeader) ||
            hash_equals($sec, $querySecret)
        )) {
            $authorized = true;
            break;
        }
    }

    if (! $authorized) {
        abort(401, 'Unauthorized cron execution');
    }

    $startedAt = microtime(true);

    if ($task === 'discovery') {
        $tokenSummary = app(\App\Services\HighLevelOAuthService::class)->refreshExpiring();
        $exit = \Illuminate\Support\Facades\Artisan::call('integration:discover');
        $run = \App\Models\SyncRun::where('type', 'discovery')->latest('id')->first();

        $txSummary = null;
        if (config('integration.transactions.enabled') && (microtime(true) - $startedAt) < 15) {
            try {
                $txSummary = app(\App\Services\TransactionDiscoveryService::class)->run();
            } catch (\Throwable) {
            }
        }

        $queueProcessed = 0;
        if (
            config('integration.sync.enabled')
            && config('queue.default') === 'database'
            && (microtime(true) - $startedAt) < 22
            && \Illuminate\Support\Facades\DB::table('jobs')->exists()
        ) {
            for ($i = 0; $i < 3; $i++) {
                if (! \Illuminate\Support\Facades\DB::table('jobs')->exists()) {
                    break;
                }
                $qExit = \Illuminate\Support\Facades\Artisan::call('queue:work', [
                    'connection'        => 'database',
                    '--once'            => true,
                    '--tries'           => 1,
                    '--timeout'         => 15,
                    '--stop-when-empty' => true,
                ]);
                if ($qExit === 0) {
                    $queueProcessed++;
                } else {
                    break;
                }
                if ((microtime(true) - $startedAt) > 24) {
                    break;
                }
            }
        }

        $duration = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json([
            'status'          => $exit === 0 ? 'completed' : 'failed',
            'task'            => $task,
            'duration_ms'     => $duration,
            'run_id'          => $run?->id,
            'run_status'      => $run?->status,
            'stats'           => $run?->stats,
            'tokens'          => $tokenSummary,
            'transactions'    => $txSummary,
            'queue_processed' => $queueProcessed,
            'error'           => $run?->error,
        ], $exit === 0 ? 200 : 500);
    } elseif ($task === 'tokens') {
        $tokenSummary = app(\App\Services\HighLevelOAuthService::class)->refreshExpiring();
        $duration = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json([
            'status'      => $tokenSummary['failed'] === 0 ? 'completed' : 'partial',
            'task'        => $task,
            'duration_ms' => $duration,
            'tokens'      => $tokenSummary,
        ], $tokenSummary['failed'] === 0 ? 200 : 500);
    } elseif ($task === 'queue') {
        // Vercel serverless: drain as many queued jobs as fit in a time budget
        // (maxDuration=30s). Called frequently by the GitHub Actions queue drainer.
        $budget = (float) $request->query('budget', 22);
        $budget = max(5, min(24, $budget));

        // Recover records orphaned in 'processing' by a killed invocation:
        // send them back to pending so dispatchPending() re-queues them.
        $recovered = \App\Models\LaundrycardSourceRecord::where('processing_status', \App\Models\LaundrycardSourceRecord::PROCESSING)
            ->where(fn ($q) => $q->whereNull('last_attempt_at')->orWhere('last_attempt_at', '<', now()->subMinutes(15)))
            ->update(['processing_status' => \App\Models\LaundrycardSourceRecord::PENDING]);

        $processed = 0;
        $failed    = 0;
        while ((microtime(true) - $startedAt) < $budget) {
            if (! \Illuminate\Support\Facades\DB::table('jobs')->where('available_at', '<=', now()->timestamp)->whereNull('reserved_at')->exists()) {
                break; // nothing runnable right now
            }
            $exit = \Illuminate\Support\Facades\Artisan::call('queue:work', [
                'connection' => config('queue.default'),
                '--once'    => true,
                '--tries'   => 1,
                '--timeout' => 20,
                '--stop-when-empty' => true,
            ]);
            $exit === 0 ? $processed++ : $failed++;
            if ($failed >= 3) {
                break;
            }
        }
        $backlog = \Illuminate\Support\Facades\DB::table('jobs')->count();
        $duration = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json([
            'status'      => 'completed',
            'task'        => $task,
            'processed'   => $processed,
            'failed'      => $failed,
            'recovered'   => $recovered,
            'backlog'     => $backlog,
            'duration_ms' => $duration,
        ]);
    } elseif ($task === 'transact') {
        // Transaction ingestion — only runs if enabled via config.
        if (! config('integration.transactions.enabled')) {
            return response()->json(['status' => 'skipped', 'reason' => 'transaction_ingestion_disabled'], 200);
        }
        $exit = \Illuminate\Support\Facades\Artisan::call('integration:ingest-transactions');
        $run  = \App\Models\SyncRun::where('type', 'transaction_ingest')->latest('id')->first();
        $duration = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json([
            'status'     => $exit === 0 ? 'completed' : 'failed',
            'task'       => $task,
            'duration_ms' => $duration,
            'run_id'     => $run?->id,
            'run_status' => $run?->status,
            'stats'      => $run?->stats,
        ], $exit === 0 ? 200 : 500);
    } elseif ($task === 'metrics') {
        $exit = \Illuminate\Support\Facades\Artisan::call('integration:daily-metrics');
        $duration = (int) round((microtime(true) - $startedAt) * 1000);

        return response()->json([
            'status'      => $exit === 0 ? 'completed' : 'failed',
            'task'        => $task,
            'duration_ms' => $duration,
        ], $exit === 0 ? 200 : 500);
    } else {
        abort(404);
    }
};

Route::get('/api/cron/{task}', $cronHandler)->whereIn('task', ['discovery', 'queue', 'transact', 'tokens', 'metrics'])->name('cron.task');
Route::get('/cron/{task}', $cronHandler)->whereIn('task', ['discovery', 'queue', 'transact', 'tokens', 'metrics']);

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'overview'])->name('overview');
    Route::middleware('super-admin')->group(function () {
        Route::get('/access-requests', [AdminAccessReviewController::class, 'index'])->name('access-requests.index');
        Route::get('/access-requests/{accessRequest}', [AdminAccessReviewController::class, 'show'])->name('access-requests.show');
        Route::post('/access-requests/{accessRequest}/approve', [AdminAccessReviewController::class, 'approve'])->name('access-requests.approve');
        Route::post('/access-requests/{accessRequest}/decline', [AdminAccessReviewController::class, 'decline'])->name('access-requests.decline');
        Route::post('/access-requests/{accessRequest}/resend-decision', [AdminAccessReviewController::class, 'resendDecision'])->name('access-requests.resend-decision');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/feed', [AdminNotificationController::class, 'feed'])->name('notifications.feed');
        Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [AdminNotificationController::class, 'open'])->name('notifications.open');
    });
    Route::get('/installations', [DashboardController::class, 'installations'])->name('installations');
    Route::get('/mappings', [DashboardController::class, 'mappings'])->name('mappings');
    Route::get('/records/export', [DashboardController::class, 'exportRecords'])->name('records.export');
    Route::get('/records', [DashboardController::class, 'records'])->name('records');
    Route::get('/transactions/export', [DashboardController::class, 'exportTransactions'])->name('transactions.export');
    Route::get('/transactions', [DashboardController::class, 'transactions'])->name('transactions');
    Route::get('/logs', [DashboardController::class, 'logs'])->name('logs');
    Route::get('/failed', [DashboardController::class, 'failed'])->name('failed');
    Route::get('/developer', [DashboardController::class, 'developer'])->name('developer');
    Route::get('/oauth/diagnose', [DashboardController::class, 'oauthDiagnose'])->name('oauth.diagnose');

    Route::get('/connect', [MappingController::class, 'connect'])->name('connect');
    Route::post('/connections/{connection}/test', [MappingController::class, 'testConnection'])->name('connections.test');
    Route::post('/connections/{connection}/refresh', [MappingController::class, 'refreshConnection'])->name('connections.refresh');
    Route::post('/connections/refresh-all', [MappingController::class, 'refreshAllConnections'])->name('connections.refresh-all');
    Route::post('/connections/{connection}/disconnect', [MappingController::class, 'disconnect'])->name('connections.disconnect');
    Route::post('/mappings/auto-map', [MappingController::class, 'runAutoMap'])->name('mappings.auto-map');

    Route::get('/monitoring/updates', [DashboardController::class, 'updates'])->name('monitoring.updates');

    // Developer tools — Phase 1–8 additions
    Route::post('/developer/sync-preview', [DeveloperController::class, 'syncPreview'])->name('developer.sync-preview');
    Route::post('/developer/sync-dry-run', [DeveloperController::class, 'syncDryRun'])->name('developer.sync-dry-run');
    Route::post('/developer/config-diagnostics', [DeveloperController::class, 'configDiagnostics'])->name('developer.config-diagnostics');
    Route::post('/developer/tag-preview', [DeveloperController::class, 'tagPreview'])->name('developer.tag-preview');
    Route::post('/developer/enrich-preview', [DeveloperController::class, 'enrichPreview'])->name('developer.enrich-preview');
});
