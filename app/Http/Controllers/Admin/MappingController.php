<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\Integration\IntegrationException;
use App\Http\Controllers\Controller;
use App\Models\GhlConnection;
use App\Services\BranchMappingService;
use App\Services\HighLevelClient;
use App\Services\HighLevelOAuthService;
use Illuminate\Http\Request;

/**
 * Handles GHL OAuth connection lifecycle and branch mapping triggers.
 */
class MappingController extends Controller
{
    /**
     * Redirect the admin browser to the GHL Marketplace install URL.
     * The OAuth callback handles persisting the connection AND
     * auto-mapping it to the best-matching LaundryCard store automatically.
     */
    public function connect(Request $request, HighLevelOAuthService $oauth)
    {
        try {
            return redirect()->away($oauth->authorizationUrl($request->user()->id));
        } catch (IntegrationException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /** Verify the GHL API is still reachable for this connection. */
    public function testConnection(GhlConnection $connection, HighLevelClient $ghl)
    {
        try {
            $r = $ghl->testConnection($connection);

            return back()->with('result', [
                'title' => 'GHL connection test: OK',
                'data'  => ['location' => $r['location_name'], 'http_status' => $r['http_status']],
            ]);
        } catch (IntegrationException $e) {
            app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                'ghl_connection_test_failed',
                'GoHighLevel connection test failed',
                'A GoHighLevel connection test failed. Review the connection and API activity details.',
                'warning',
                routeName: 'admin.installations',
            );
            return back()->with('error', 'GHL connection test failed: '.$e->getMessage());
        }
    }

    /** Manually trigger token refresh for a specific GHL connection. */
    public function refreshConnection(GhlConnection $connection, HighLevelOAuthService $oauth)
    {
        try {
            $fresh = $oauth->refresh($connection, force: true);
            $expiry = $fresh->expires_at ? $fresh->expires_at->diffForHumans() : 'unknown';
            app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                'ghl_token_refreshed',
                'GoHighLevel token refreshed',
                'A GoHighLevel connection token was refreshed successfully.',
                'success',
                routeName: 'admin.installations',
            );

            return back()->with('flash_success', "✅ Token for '{$fresh->location_name}' refreshed successfully! Valid until {$fresh->expires_at?->format('M d, Y H:i:s')} UTC ({$expiry}).");
        } catch (\Throwable $e) {
            app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                'ghl_token_refresh_failed',
                'GoHighLevel token refresh failed',
                'A GoHighLevel connection token could not be refreshed. Review the connection status and API activity.',
                'warning',
                routeName: 'admin.installations',
            );
            return back()->with('error', "Failed to refresh token for '{$connection->location_name}': ".$e->getMessage());
        }
    }

    /** Manually trigger token refresh for all active GHL connections. */
    public function refreshAllConnections(HighLevelOAuthService $oauth)
    {
        try {
            $summary = $oauth->refreshExpiring(windowSeconds: 86400 * 30, force: true);
            if ($summary['refreshed'] > 0 || $summary['failed'] > 0) {
                $needsAttention = $summary['failed'] > 0;
                app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                    $needsAttention ? 'ghl_token_refresh_failed' : 'ghl_tokens_refreshed',
                    $needsAttention ? 'Some GoHighLevel tokens need attention' : 'GoHighLevel tokens refreshed',
                    "{$summary['refreshed']} tokens refreshed; {$summary['skipped']} skipped; {$summary['failed']} failed.",
                    $needsAttention ? 'warning' : 'success',
                    routeName: 'admin.installations',
                );
            }

            return back()->with('flash_success', "✅ Batch token rotation completed: {$summary['refreshed']} refreshed, {$summary['skipped']} skipped, {$summary['failed']} failed.");
        } catch (\Throwable $e) {
            app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                'ghl_token_refresh_failed',
                'GoHighLevel token refresh failed',
                'The batch token refresh could not complete. Review the connection status and API activity.',
                'warning',
                routeName: 'admin.installations',
            );
            return back()->with('error', 'Batch token rotation failed: '.$e->getMessage());
        }
    }

    /**
     * Locally mark a connection as disconnected.
     * The branch mapping is preserved so reinstalling resumes it automatically.
     */
    public function disconnect(Request $request, GhlConnection $connection, HighLevelOAuthService $oauth)
    {
        $request->validate(['confirm' => 'accepted']);
        $oauth->disconnect($connection);
        app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
            'ghl_connection_disconnected',
            'GoHighLevel location disconnected',
            'A GoHighLevel location was disconnected. Its branch mapping remains available for a later reinstall.',
            'warning',
            routeName: 'admin.installations',
        );

        return back()->with('status', 'Connection disconnected locally. Reinstall the app to resume sync.');
    }

    /**
     * Trigger auto-mapping of all unmapped stores to their configured GHL locations.
     * Uses the explicit INTEGRATION_BRANCH_LOCATION_MAP config for deterministic wiring.
     */
    public function runAutoMap(BranchMappingService $mapper)
    {
        try {
            $mapped = $mapper->autoMapAll();

            $total = \App\Models\LaundrycardStore::where('status', 'active')->count();
            $verified = \App\Models\BranchMapping::where('status', \App\Models\BranchMapping::VERIFIED)->count();

            if ($mapped > 0) {
                app(\App\Services\AdminAccessNotificationService::class)->notifyActivity(
                    'branch_mappings_created',
                    'Branch mapping updated',
                    "{$mapped} LaundryCard branch mappings were created and verified.",
                    'success',
                    routeName: 'admin.mappings',
                );
                return back()->with('status', "✅ Auto-mapping complete: {$mapped} new mapping(s) created. {$verified}/{$total} branches are now verified.");
            }

            if ($verified === $total && $total > 0) {
                return back()->with('status', "All {$total} branches are already mapped and verified. No changes needed.");
            }

            $unmapped = $total - $verified;
            return back()->with('error', "Auto-mapping could not resolve {$unmapped} branch(es). Check that the INTEGRATION_BRANCH_LOCATION_MAP config contains the correct store-to-location pairs and that both stores and OAuth connections are active.");
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Auto-mapping failed: ' . $e->getMessage());
        }
    }
}
