<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="referrer" content="@yield('referrer_policy', 'strict-origin-when-cross-origin')">
  <meta name="description" content="@yield('description', 'LaundryCard administrator access.')">
  <title>@yield('title', 'LaundryCard admin access')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&amp;family=JetBrains+Mono:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
  <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ @filemtime(public_path('css/login.css')) }}">
  @stack('styles')
  <x-theme-assets />
</head>
<body class="login-page">
  <div class="theme-standalone"><x-theme-toggle id="auth-theme" /></div>
  <main class="login-shell">
    <section class="login-ticket @yield('ticket_class')" aria-labelledby="auth-title">
      <div class="login-ticket-main">
        @yield('auth-content')
      </div>
      @include('auth.partials.brand-panel')
    </section>
  </main>
  @stack('scripts')
</body>
</html>
