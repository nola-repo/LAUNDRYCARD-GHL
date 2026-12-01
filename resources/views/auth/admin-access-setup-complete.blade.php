@extends('layouts.auth')
@section('title', 'Password set · LaundryCard')
@section('description', 'Your LaundryCard administrator account is ready.')
@section('ticket_class', 'login-ticket--access login-ticket--message')
@section('auth-content')
  <div class="login-access-label"><span aria-hidden="true"></span> Account ready</div>
  <h1 id="auth-title">Password set</h1>
  <p class="login-intro">Your administrator account is ready. Sign in with your email and the password you just created.</p>
  <a class="login-submit access-link-button" href="{{ route('login') }}">Go to sign in</a>
@endsection
