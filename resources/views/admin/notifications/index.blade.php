@extends('layouts.app')
@section('title', 'Notifications')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-notifications.css') }}?v={{ @filemtime(public_path('css/admin-notifications.css')) }}">
@endpush
@section('content')
<x-admin-workspace class="admin-notifications-workspace" title="Notifications" eyebrow="Super administrator · Live activity" description="A private activity history for access requests, customer records, synchronization, reloads, and connections.">
  <x-slot:context><strong>Private to {{ config('access.super_admin_email') }}</strong>Notifications stay in this account and do not depend on email delivery.</x-slot:context>
  <x-slot:actions>
    <a class="admin-action" href="{{ route('admin.access-requests.index') }}">Review requests</a>
    @if($unreadCount > 0)
      <form method="post" action="{{ route('admin.notifications.read-all') }}">
        @csrf
        <button class="admin-action" type="submit">Mark all as read</button>
      </form>
    @endif
  </x-slot:actions>

  <section class="workspace-panel notification-page-panel" aria-labelledby="all-notifications-title">
    <div class="workspace-panel-head">
      <div>
          <h2 id="all-notifications-title">All activity</h2>
        <p>{{ $unreadCount }} unread · {{ $totalCount }} total · Newest first</p>
      </div>
    </div>

    @if($notifications->count())
      <div class="notification-list notification-list--page" aria-label="All access notifications">
        @foreach($notifications as $notification)
          <x-admin-notification-item :notification="$notification" />
        @endforeach
      </div>
      <div class="workspace-pagination">{{ $notifications->links() }}</div>
    @else
      <div class="notification-empty notification-empty--page">
        <span class="notification-empty-icon" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg>
        </span>
        <strong>No access updates yet</strong>
        <p>Admin access, customer sync, reloads, and connection updates will be collected here.</p>
      </div>
    @endif
  </section>
</x-admin-workspace>
@endsection
