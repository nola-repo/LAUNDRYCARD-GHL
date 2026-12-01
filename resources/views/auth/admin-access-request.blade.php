@extends('layouts.auth')
@section('title', 'Request admin access · LaundryCard')
@section('description', 'Request administrator access to the LaundryCard integration console.')
@section('ticket_class', 'login-ticket--access')
@section('auth-content')
  <div class="login-access-label"><span aria-hidden="true"></span> Access request</div>
  <h1 id="auth-title">Request admin access</h1>
  <p class="login-intro">Tell us who you are and why you need access. A current administrator will review your request.</p>

  @if($errors->has('delivery'))
    <div class="access-message access-message--error" role="alert">{{ $errors->first('delivery') }}</div>
  @endif

  <form class="login-form access-request-form" method="post" action="{{ route('admin-access.request.store') }}" novalidate data-access-form data-busy-message="Please wait while we send your confirmation email.">
    @csrf
    <div class="access-honeypot" aria-hidden="true"><label for="company-website">Company website</label><input id="company-website" type="text" name="company_website" tabindex="-1" autocomplete="off"></div>

    <div class="login-field">
      <label for="request-name">Full name</label>
      <div class="login-input-wrap">
        <svg class="login-input-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        <input id="request-name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required data-error="request-name-error" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if($errors->has('name')) aria-describedby="request-name-error" @endif>
      </div>
      <p id="request-name-error" class="login-field-error" role="alert" @if(!$errors->has('name')) hidden @endif>@error('name'){{ $message }}@enderror</p>
    </div>

    <div class="login-field">
      <label for="request-email">Work email address</label>
      <div class="login-input-wrap">
        <svg class="login-input-icon" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg>
        <input id="request-email" type="email" name="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="email" maxlength="255" required data-error="request-email-error" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if($errors->has('email')) aria-describedby="request-email-error" @endif>
      </div>
      <p id="request-email-error" class="login-field-error" role="alert" @if(!$errors->has('email')) hidden @endif>@error('email'){{ $message }}@enderror</p>
    </div>

    <div class="login-field">
      <label for="request-reason">Why do you need access? <span class="access-optional">Optional</span></label>
      <textarea class="access-reason" id="request-reason" name="reason" rows="3" maxlength="600" aria-describedby="request-reason-help request-reason-error" data-error="request-reason-error">{{ old('reason') }}</textarea>
      <p class="access-field-help" id="request-reason-help">A short note helps the administrator review your request. Don’t include passwords or customer details.</p>
      <p id="request-reason-error" class="login-field-error" role="alert" @if(!$errors->has('reason')) hidden @endif>@error('reason'){{ $message }}@enderror</p>
    </div>

    <button class="login-submit" type="submit" data-access-submit data-busy-label="Sending request…"><span>Send request</span></button>
    <p class="access-form-status" role="status" data-access-status></p>
  </form>

  <div class="access-email-note"><strong>No password needed.</strong> We’ll confirm your email first, then send you updates while an administrator reviews your request.</div>
  <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
@endsection

@push('scripts')
  <script src="{{ asset('js/admin-access.js') }}?v={{ @filemtime(public_path('js/admin-access.js')) }}" defer></script>
@endpush
