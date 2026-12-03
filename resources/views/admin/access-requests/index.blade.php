@extends('layouts.app')
@section('title', 'Admin access requests')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-access.css') }}?v={{ filemtime(public_path('css/admin-access.css')) }}">
@endpush
@section('content')
<x-admin-workspace class="admin-access-workspace" title="Admin access requests" eyebrow="Account access · Review queue" description="Review verified requests and decide who can sign in to the integration console.">
  <x-slot:context><strong>Super admin review</strong>Only {{ config('access.super_admin_email') }} can decide access. Applicants confirm their email first.</x-slot:context>
  <x-slot:navigation><a href="#access-pending">Needs review</a><a href="#access-history">Recent decisions</a></x-slot:navigation>
  <x-slot:actions><a class="admin-action" href="{{ route('admin.overview') }}">Overview</a></x-slot:actions>

  @if(session('success'))
    <div class="access-admin-flash access-admin-flash--success" role="status">{{ session('success') }}</div>
  @endif
  @if(session('warning'))
    <div class="access-admin-flash access-admin-flash--warning" role="alert">{{ session('warning') }}</div>
  @endif

  <section class="workspace-panel access-admin-panel" id="access-pending" aria-labelledby="access-pending-title">
    <div class="workspace-panel-head">
      <div><h2 id="access-pending-title">Needs review</h2><p>{{ $pending->total() }} verified {{ \Illuminate\Support\Str::plural('request', $pending->total()) }} · Newest first</p></div>
    </div>

    @if($pending->count())
      <div class="access-request-list">
        @foreach($pending as $request)
          <article class="access-request-row">
            <div class="access-request-row-main">
              <div class="access-request-row-heading"><h3>{{ $request->name }}</h3><span class="access-status access-status--pending">Waiting for review</span></div>
              <a class="access-request-email" href="mailto:{{ $request->email }}">{{ $request->email }}</a>
              @if($request->reason)<p class="access-request-reason">{{ $request->reason }}</p>@endif
              <p class="access-request-meta">Email confirmed · {{ $request->email_verified_at->utc()->format('M j, Y H:i') }} UTC</p>
            </div>
            <a class="admin-action admin-action-primary access-review-action" href="{{ route('admin.access-requests.show', $request) }}">Review request</a>
          </article>
        @endforeach
      </div>
      <div class="workspace-pagination">{{ $pending->links() }}</div>
    @else
      <div class="workspace-empty"><span aria-hidden="true" class="workspace-empty-mark">✓</span><strong>No requests waiting</strong><p>Verified access requests will appear here. Unconfirmed email requests stay out of the review queue.</p></div>
    @endif
  </section>

  <section class="workspace-panel access-admin-panel" id="access-history" aria-labelledby="access-history-title">
    <div class="workspace-panel-head">
      <div><h2 id="access-history-title">Recent decisions</h2><p>Latest 12 requests reviewed</p></div>
    </div>
    @if($recent->isNotEmpty())
      <div class="access-history-list">
        @foreach($recent as $request)
          <a class="access-history-row" href="{{ route('admin.access-requests.show', $request) }}">
            <span class="access-status {{ $request->status === \App\Models\AdminAccessRequest::APPROVED ? 'access-status--approved' : 'access-status--declined' }}">{{ $request->status === \App\Models\AdminAccessRequest::APPROVED ? 'Approved' : 'Declined' }}</span>
            <span class="access-history-person"><strong>{{ $request->name }}</strong><small>{{ $request->email }}</small></span>
            <span class="access-history-date">{{ $request->reviewed_at?->utc()->format('M j, Y H:i') }} UTC</span>
            @if(!$request->decision_email_sent_at)<span class="access-email-status">Email needs attention</span>@endif
          </a>
        @endforeach
      </div>
    @else
      <div class="workspace-empty"><span aria-hidden="true" class="workspace-empty-mark">—</span><strong>No decisions yet</strong><p>Approved and declined requests will be listed here.</p></div>
    @endif
  </section>
</x-admin-workspace>
@endsection
