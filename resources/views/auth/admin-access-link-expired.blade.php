@extends('layouts.auth')
@section('title', 'Link expired · LaundryCard')
@section('description', 'This LaundryCard admin access link is no longer available.')
@section('ticket_class', 'login-ticket--access login-ticket--message')
@section('auth-content')
  <div class="login-access-label"><span aria-hidden="true"></span> Link unavailable</div>
  <h1 id="auth-title">This link expired</h1>
  <p class="login-intro">For your security, confirmation links expire after one hour and password setup links expire after 24 hours. If you already confirmed your email, your request is still in review.</p>
  <div class="access-email-note"><strong>Need a fresh password setup link?</strong> Contact an administrator and ask them to resend your approval email.</div>
  <a class="login-submit access-link-button" href="{{ route('admin-access.request') }}">Request access</a>
  <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
@endsection
