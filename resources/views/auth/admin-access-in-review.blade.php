@extends('layouts.auth')
@section('title', 'Request in review · LaundryCard')
@section('description', 'Your LaundryCard admin access request is waiting for review.')
@section('ticket_class', 'login-ticket--access login-ticket--message')
@section('auth-content')
  <div class="login-access-label"><span aria-hidden="true"></span> Request received</div>
  <h1 id="auth-title">You’re in the review queue</h1>
  <p class="login-intro">Your email is confirmed and an administrator has been notified. You don’t need to keep this page open.</p>
  <div class="access-review-status" role="status"><span class="access-review-pulse" aria-hidden="true"></span><div><strong>Waiting for an administrator</strong><p>We’ll email you as soon as your request is approved or declined.</p></div></div>
  <div class="access-email-note"><strong>If approved:</strong> you’ll get a one-time link to choose your own password. It expires after 24 hours. We never email passwords.</div>
  <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
@endsection
