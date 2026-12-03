<div class="admin-notification-center" data-notification-center>
  <button
    class="notification-trigger"
    type="button"
    aria-controls="admin-notification-drawer"
    aria-expanded="false"
    aria-label="Notifications{{ $adminNotificationUnreadCount ? ', '.$adminNotificationUnreadCount.' unread' : '' }}"
    data-notification-toggle
  >
    <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
      <path d="M10 21h4"></path>
    </svg>
    <span class="notification-trigger-label">Notifications</span>
    @if($adminNotificationUnreadCount > 0)
      <span class="notification-count" aria-hidden="true">{{ $adminNotificationUnreadCount > 99 ? '99+' : $adminNotificationUnreadCount }}</span>
    @endif
  </button>

  <section class="notification-drawer" id="admin-notification-drawer" aria-labelledby="notification-drawer-title" hidden data-notification-drawer>
    <header class="notification-drawer-header">
      <div>
        <p class="notification-drawer-eyebrow">Access activity</p>
        <h2 id="notification-drawer-title">Notifications</h2>
        <p class="notification-drawer-summary">
          {{ $adminNotificationUnreadCount ? $adminNotificationUnreadCount.' unread' : 'You’re all caught up' }}
        </p>
      </div>
      <button class="notification-close" type="button" aria-label="Close notifications" data-notification-close>
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"></path></svg>
      </button>
    </header>

    @if($adminNotificationUnreadCount > 0)
      <form class="notification-mark-all" method="post" action="{{ route('admin.notifications.read-all') }}">
        @csrf
        <button type="submit">Mark all as read</button>
      </form>
    @endif

    @if($adminNotificationPreview->isNotEmpty())
      <div class="notification-list" aria-label="Recent access notifications">
        @foreach($adminNotificationPreview->take(5) as $notification)
          <x-admin-notification-item :notification="$notification" compact />
        @endforeach
      </div>
      @if($adminNotificationTotalCount > 5)
        <a class="notification-show-more" href="{{ route('admin.notifications.index') }}">
          <span>Show more</span>
          <span class="notification-show-more-count">{{ $adminNotificationTotalCount - 5 }} older</span>
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path></svg>
        </a>
      @endif
    @else
      <div class="notification-empty">
        <span class="notification-empty-icon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg>
        </span>
        <strong>No access updates yet</strong>
        <p>Verified requests and account changes will appear here.</p>
      </div>
    @endif
  </section>
</div>
