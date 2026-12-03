@extends('layouts.app')
@section('title', 'Review admin access request')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin-access.css') }}?v={{ filemtime(public_path('css/admin-access.css')) }}">
@endpush
@section('content')
<x-admin-workspace class="admin-access-workspace" title="Review access request" eyebrow="Account access · Request #{{ $accessRequest->id }}" description="Check the verified contact and request details before deciding.">
  <x-slot:context><strong>Super admin review</strong>Approve to grant access; new applicants receive a one-time password setup link.</x-slot:context>
  <x-slot:actions><a class="admin-action" href="{{ route('admin.access-requests.index') }}">All requests</a></x-slot:actions>

  @if(session('success'))
    <div class="access-admin-flash access-admin-flash--success" role="status">{{ session('success') }}</div>
  @endif
  @if(session('warning'))
    <div class="access-admin-flash access-admin-flash--warning" role="alert">{{ session('warning') }}</div>
  @endif
  @if($errors->has('decision'))
    <div class="access-admin-flash access-admin-flash--warning" role="alert">{{ $errors->first('decision') }}</div>
  @endif

  <section class="workspace-panel access-detail-panel" aria-labelledby="access-detail-title">
    <div class="access-detail-heading">
      <div><span class="workspace-kicker">Applicant</span><h2 id="access-detail-title">{{ $accessRequest->name }}</h2></div>
      <span class="access-status access-status--{{ $accessRequest->status }}">{{ ucfirst($accessRequest->status) }}</span>
    </div>

    <dl class="access-detail-grid">
      <div><dt>Email address</dt><dd><a href="mailto:{{ $accessRequest->email }}">{{ $accessRequest->email }}</a></dd></div>
      <div><dt>Email confirmed</dt><dd>{{ $accessRequest->email_verified_at?->utc()->format('M j, Y H:i') ?? 'Not confirmed' }}{{ $accessRequest->email_verified_at ? ' UTC' : '' }}</dd></div>
      <div><dt>Request received</dt><dd>{{ $accessRequest->created_at->utc()->format('M j, Y H:i') }} UTC</dd></div>
      <div><dt>Decision</dt><dd>{{ $accessRequest->reviewed_at?->utc()->format('M j, Y H:i') ? $accessRequest->reviewed_at->utc()->format('M j, Y H:i').' UTC' : 'Waiting for review' }}</dd></div>
      <div class="access-detail-note"><dt>Why they need access</dt><dd>{{ $accessRequest->reason ?: 'No note provided.' }}</dd></div>
      @if($accessRequest->decision_note)<div class="access-detail-note"><dt>Message sent with decision</dt><dd>{{ $accessRequest->decision_note }}</dd></div>@endif
    </dl>

    @if($accessRequest->status === \App\Models\AdminAccessRequest::APPROVED && !$accessRequest->account_activated_at)
      <div class="access-admin-flash access-admin-flash--info"><strong>Approved; waiting for password setup.</strong> The applicant can’t sign in until they use their one-time setup link.</div>
    @elseif($accessRequest->account_activated_at)
      <div class="access-admin-flash access-admin-flash--success"><strong>Account active.</strong> This email can sign in as an administrator.</div>
    @endif

    @if(!$accessRequest->decision_email_sent_at && $accessRequest->status !== \App\Models\AdminAccessRequest::PENDING)
      <div class="access-admin-flash access-admin-flash--warning"><strong>Decision saved; email not delivered.</strong> Check the mail service settings, then resend the message.</div>
      <form method="post" action="{{ route('admin.access-requests.resend-decision', $accessRequest) }}" class="access-resend-form">
        @csrf
        <button class="admin-action admin-action-primary" type="submit">Resend decision email</button>
      </form>
    @elseif($accessRequest->decision_email_sent_at)
      <p class="access-delivery-meta">Decision email sent · {{ $accessRequest->decision_email_sent_at->utc()->format('M j, Y H:i') }} UTC</p>
    @endif
  </section>

  @if($accessRequest->isAwaitingReview())
    <section class="workspace-panel access-decision-panel" aria-labelledby="access-decision-title">
      <div class="workspace-panel-head"><div><h2 id="access-decision-title">Choose an outcome</h2><p>The applicant will receive an email after you decide.</p></div></div>
      <div class="access-decision-actions">
        <button type="button" class="admin-action admin-action-primary" data-confirm-open="approve-access-{{ $accessRequest->id }}">Approve access</button>
        <button type="button" class="admin-action access-decline-trigger" data-confirm-open="decline-access-{{ $accessRequest->id }}">Decline request</button>
      </div>

      <x-confirm-action id="approve-access-{{ $accessRequest->id }}" title="Approve admin access?" :action="route('admin.access-requests.approve', $accessRequest)" confirm-label="Approve access" busy-label="Approving…">
        <p>This grants <strong>{{ $accessRequest->email }}</strong> administrator access. A new applicant will receive a one-time link to set a password.</p>
      </x-confirm-action>

      <x-confirm-action id="decline-access-{{ $accessRequest->id }}" title="Decline this request?" :action="route('admin.access-requests.decline', $accessRequest)" confirm-label="Decline request" busy-label="Sending decision…" data-open-on-load="{{ $errors->has('decision_note') ? 'true' : 'false' }}">
        <p>This tells <strong>{{ $accessRequest->email }}</strong> that their request was declined. The note below is included in their email.</p>
        <label class="access-decision-label" for="decision-note">Message to applicant <span>Optional</span></label>
        <textarea class="access-decision-textarea" id="decision-note" name="decision_note" rows="3" maxlength="500" aria-describedby="decision-note-help decision-note-error" aria-invalid="{{ $errors->has('decision_note') ? 'true' : 'false' }}">{{ old('decision_note') }}</textarea>
        <p class="access-decision-help" id="decision-note-help">Keep the note brief. It will be emailed to the applicant.</p>
        <p class="access-decision-error" id="decision-note-error" role="alert" @if(!$errors->has('decision_note')) hidden @endif>@error('decision_note'){{ $message }}@enderror</p>
      </x-confirm-action>
    </section>
  @endif
</x-admin-workspace>
@endsection

@push('scripts')
  <script src="{{ asset('js/admin-actions.js') }}?v={{ filemtime(public_path('js/admin-actions.js')) }}" defer></script>
@endpush
