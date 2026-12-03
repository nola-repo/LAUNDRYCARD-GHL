<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccessRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminNotificationController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Schema::hasTable('notifications'), 503, 'Notifications are not available until the database migration is applied.');

        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unreadCount = $user->unreadNotifications()->count();
        $totalCount = $user->notifications()->count();

        return view('admin.notifications.index', compact('notifications', 'unreadCount', 'totalCount'));
    }

    public function open(Request $request, string $notification)
    {
        $notification = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $notification->markAsRead();

        $requestId = filter_var($notification->data['request_id'] ?? null, FILTER_VALIDATE_INT);
        $accessRequest = $requestId ? AdminAccessRequest::query()->find($requestId) : null;

        if ($accessRequest) {
            return redirect()->route('admin.access-requests.show', $accessRequest);
        }

        $routeName = $notification->data['route_name'] ?? null;
        $allowedRoutes = ['admin.overview', 'admin.records', 'admin.transactions', 'admin.installations', 'admin.mappings', 'admin.access-requests.index'];

        if (is_string($routeName) && in_array($routeName, $allowedRoutes, true)) {
            return redirect()->route($routeName);
        }

        return redirect()->route('admin.overview');
    }

    public function feed(Request $request)
    {
        abort_unless(Schema::hasTable('notifications'), 503, 'Notifications are not available until the database migration is applied.');

        $user = $request->user();
        $preview = $user->notifications()->latest()->limit(5)->get();
        $unreadCount = $user->unreadNotifications()->count();
        $totalCount = $user->notifications()->count();
        $contentHtml = view('admin.notifications._drawer-content', compact('preview', 'unreadCount', 'totalCount'))->render();

        return response()->json([
            'content_html' => $contentHtml,
            'latest_id' => $preview->first()?->id,
            'unread_count' => $unreadCount,
            'total_count' => $totalCount,
            'latest_updated_at' => $preview->first()?->updated_at?->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
