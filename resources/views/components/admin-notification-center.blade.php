@props([
  'preview' => collect(),
  'unreadCount' => 0,
  'totalCount' => 0,
])
<div
  class="admin-notification-center"
  data-notification-center
  data-feed-url="{{ route('admin.notifications.feed') }}"
  data-latest-id="{{ $preview->first()?->id ?? '' }}"
  data-unread-count="{{ $unreadCount }}"
  data-total-count="{{ $totalCount }}"
  data-latest-updated-at="{{ $preview->first()?->updated_at?->toIso8601String() ?? '' }}"
>
  <button
    class="notification-trigger{{ $unreadCount > 0 ? ' has-unread' : '' }}"
    type="button"
    aria-controls="admin-notification-drawer"
    aria-expanded="false"
    aria-label="Notifications{{ $unreadCount ? ', '.$unreadCount.' unread' : '' }}"
    title="Notifications"
    data-notification-toggle
  >
    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
      <path d="M10 21h4"></path>
    </svg>
    @if($unreadCount > 0)
      <span class="notification-count" aria-hidden="true" data-notification-count>{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
    @endif
  </button>

  <section class="notification-drawer" id="admin-notification-drawer" aria-labelledby="notification-drawer-title" hidden data-notification-drawer>
    <header class="notification-drawer-header">
      <div>
        <p class="notification-drawer-eyebrow">Live activity</p>
        <h2 id="notification-drawer-title">Notifications</h2>
        <p class="notification-drawer-summary" aria-live="polite" data-notification-summary>
          {{ $unreadCount ? $unreadCount.' unread' : 'You’re all caught up' }}
        </p>
      </div>
      <button class="notification-close" type="button" aria-label="Close notifications" data-notification-close>
        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m18 6-12 12M6 6l12 12"></path></svg>
      </button>
    </header>

    <div class="notification-drawer-content" data-notification-content>
      @include('admin.notifications._drawer-content', compact('preview', 'unreadCount', 'totalCount'))
    </div>
  </section>
</div>
