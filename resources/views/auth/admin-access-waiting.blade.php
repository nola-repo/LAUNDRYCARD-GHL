@extends('layouts.auth')
@section('title', 'Check your email · LaundryCard')
@section('description', 'Confirm your email address to place your admin access request in review.')
@section('ticket_class', 'login-ticket--access login-ticket--message')
@section('auth-content')
  <div class="login-access-label"><span aria-hidden="true"></span> Email confirmation</div>
  <h1 id="auth-title">Check your inbox</h1>
  <p class="login-intro">If the address can receive a request, we’ve sent a confirmation link. Confirming your email places the request in the review queue.</p>

  <ol class="access-steps" aria-label="What happens next">
    <li class="access-step access-step--current"><span class="access-step-mark" aria-hidden="true">1</span><div><strong>Confirm your email</strong><p>Open the link we sent. It expires in one hour.</p></div><span class="access-step-state">Now</span></li>
    <li class="access-step"><span class="access-step-mark" aria-hidden="true">2</span><div><strong>Administrator review</strong><p>Your request waits in a secure review queue.</p></div></li>
    <li class="access-step"><span class="access-step-mark" aria-hidden="true">3</span><div><strong>Email decision</strong><p>We’ll email you when it’s approved or declined.</p></div></li>
  </ol>

  <div class="access-email-note"><strong>You can close this page.</strong> Please don’t submit another request while you wait. No password is ever sent by email.</div>
  <a class="login-request-link" href="{{ route('login') }}">Back to sign in</a>
@endsection
