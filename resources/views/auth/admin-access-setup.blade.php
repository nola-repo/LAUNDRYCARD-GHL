@extends('layouts.auth')
@section('title', $invalid ? 'Link expired · LaundryCard' : 'Set your password · LaundryCard')
@section('description', 'Set a password for your LaundryCard administrator account.')
@section('referrer_policy', 'no-referrer')
@section('ticket_class', 'login-ticket--access')
@section('auth-content')
  @if($invalid)
    <div class="login-access-label"><span aria-hidden="true"></span> Approval complete</div>
    <h1 id="auth-title">This setup link is unavailable</h1>
    <p class="login-intro">It may have expired or already been used. Ask an administrator to resend your approval email if you still need to set up your account.</p>
    <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
  @else
    <div class="login-access-label"><span aria-hidden="true"></span> Access approved</div>
    <h1 id="auth-title">Choose your password</h1>
    <p class="login-intro">Set a password for {{ $accessRequest->email }}. This one-time link expires in 24 hours.</p>

    @php($passwordMismatch = $errors->has('password') && str_contains(strtolower($errors->first('password')), 'confirm'))

    <form class="login-form access-request-form" method="post" action="{{ route('admin-access.setup.store', ['token' => $token]) }}" novalidate data-access-form data-busy-message="Creating your administrator account.">
      @csrf
      <div class="login-field">
        <label for="new-password">Password</label>
        <div class="login-input-wrap">
          <svg class="login-input-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
          <input id="new-password" type="password" name="password" autocomplete="new-password" minlength="12" required data-error="new-password-error" aria-invalid="{{ $errors->has('password') && !$passwordMismatch ? 'true' : 'false' }}" aria-describedby="new-password-help{{ $errors->has('password') && !$passwordMismatch ? ' new-password-error' : '' }}">
          <button class="login-password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle data-password-target="#new-password">Show</button>
        </div>
        <p class="access-field-help" id="new-password-help">Use at least 12 characters. A password manager is recommended.</p>
        <p id="new-password-error" class="login-field-error" role="alert" @if(!$errors->has('password') || $passwordMismatch) hidden @endif>@if($errors->has('password') && !$passwordMismatch){{ $errors->first('password') }}@endif</p>
      </div>
      <div class="login-field">
        <label for="password-confirmation">Confirm password</label>
        <div class="login-input-wrap">
          <svg class="login-input-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
          <input id="password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required data-error="password-confirmation-error" aria-invalid="{{ $passwordMismatch ? 'true' : 'false' }}" @if($passwordMismatch) aria-describedby="password-confirmation-error" @endif>
          <button class="login-password-toggle" type="button" aria-label="Show confirmation password" aria-pressed="false" data-password-toggle data-password-target="#password-confirmation">Show</button>
        </div>
        <p id="password-confirmation-error" class="login-field-error" role="alert" @if(!$passwordMismatch) hidden @endif>@if($passwordMismatch){{ $errors->first('password') }}@endif</p>
      </div>
      <button class="login-submit" type="submit" data-access-submit data-busy-label="Setting password…"><span>Set password</span></button>
      <p class="access-form-status" role="status" data-access-status></p>
    </form>
  @endif
@endsection

@push('scripts')
  <script src="{{ asset('js/admin-access.js') }}?v={{ @filemtime(public_path('js/admin-access.js')) }}" defer></script>
@endpush
