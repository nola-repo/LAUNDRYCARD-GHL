@extends('layouts.auth')
@section('title', 'Confirm your email · LaundryCard')
@section('description', 'Confirm the email address for your LaundryCard admin access request.')
@section('referrer_policy', 'no-referrer')
@section('ticket_class', 'login-ticket--access login-ticket--message')
@section('auth-content')
  @if($invalid)
    <div class="login-access-label"><span aria-hidden="true"></span> Link unavailable</div>
    <h1 id="auth-title">This link can’t be used</h1>
    <p class="login-intro">It may have expired, or this email was already confirmed. If you’ve already confirmed it, there’s nothing else to do; we’ll email you after review.</p>
    <a class="login-submit access-link-button" href="{{ route('admin-access.request') }}">Request a new link</a>
  @else
    <div class="login-access-label"><span aria-hidden="true"></span> Email confirmation</div>
    <h1 id="auth-title">{{ $accessRequest->email_verified_at ? 'Finish sending updates' : 'Confirm this is your email' }}</h1>
    <p class="login-intro">{{ $accessRequest->email_verified_at ? 'Your email is confirmed. We still need to finish sending your request notifications.' : 'Confirming your address sends your request to an administrator for review. It does not grant admin access.' }}</p>

    @if($errors->has('delivery'))
      <div class="access-message access-message--error" role="alert">{{ $errors->first('delivery') }}</div>
    @endif

    <div class="access-address-card"><span>Request for</span><strong>{{ $accessRequest->email }}</strong></div>
    <form class="access-confirm-form" method="post" action="{{ route('admin-access.confirm-email', ['token' => $token]) }}" novalidate data-access-form data-busy-message="Confirming your email and notifying the review team.">
      @csrf
      <button class="login-submit" type="submit" data-access-submit data-busy-label="Confirming…"><span>{{ $accessRequest->email_verified_at ? 'Retry email delivery' : 'Confirm email and send request' }}</span></button>
      <p class="access-form-status" role="status" data-access-status></p>
    </form>
    <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
  @endif
@endsection

@push('scripts')
  <script src="{{ asset('js/admin-access.js') }}?v={{ @filemtime(public_path('js/admin-access.js')) }}" defer></script>
@endpush
