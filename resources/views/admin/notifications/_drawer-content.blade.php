@if($unreadCount > 0)
  <form class="notification-mark-all" method="post" action="{{ route('admin.notifications.read-all') }}">
    @csrf
    <button type="submit">Mark all as read</button>
  </form>
@endif

@if($preview->isNotEmpty())
  <div class="notification-list" aria-label="Recent activity notifications">
    @foreach($preview->take(5) as $notification)
      <x-admin-notification-item :notification="$notification" compact />
    @endforeach
  </div>
  @if($totalCount > 5)
    <a class="notification-show-more" href="{{ route('admin.notifications.index') }}">
      <span>Show more</span>
      <span class="notification-show-more-count">{{ $totalCount - 5 }} older</span>
      <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path></svg>
    </a>
  @endif
@else
  <div class="notification-empty">
    <span class="notification-empty-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg>
    </span>
    <strong>No activity yet</strong>
    <p>Admin access, customer sync, reloads, and connection updates will appear here.</p>
  </div>
@endif
