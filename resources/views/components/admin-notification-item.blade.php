@props(['notification', 'compact' => false])
@php
  $level = data_get($notification->data, 'level', 'info');
  $level = in_array($level, ['success', 'warning', 'info'], true) ? $level : 'info';
@endphp
<form class="notification-entry-form" method="post" action="{{ route('admin.notifications.open', $notification->id) }}">
  @csrf
  <button class="notification-entry notification-entry--{{ $level }}{{ $notification->read_at ? ' is-read' : ' is-unread' }}{{ $compact ? ' notification-entry--compact' : '' }}" type="submit">
    <span class="notification-entry-marker" aria-hidden="true"></span>
    <span class="notification-entry-copy">
      <span class="notification-entry-title">{{ data_get($notification->data, 'title', 'Access update') }}</span>
      @if((int) data_get($notification->data, 'occurrences', 1) > 1)
        <span class="notification-event-count">{{ number_format((int) data_get($notification->data, 'occurrences')) }} updates grouped</span>
      @endif
      <span class="notification-entry-message">{{ data_get($notification->data, 'message', 'There is an update to an admin access request.') }}</span>
      <time class="notification-entry-time" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
    </span>
    @unless($notification->read_at)
      <span class="notification-new-label">New</span>
    @endunless
  </button>
</form>
