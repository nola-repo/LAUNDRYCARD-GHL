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

        $accessRequest = AdminAccessRequest::query()->find($notification->data['request_id'] ?? null);

        return $accessRequest
            ? redirect()->route('admin.access-requests.show', $accessRequest)
            : redirect()->route('admin.access-requests.index');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
