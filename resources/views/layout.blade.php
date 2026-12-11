<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123f32">
    <title>@yield('title', 'FIL Products | Year-end celebration')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/party.css') }}">
</head>
<body>
<div class="site-shell">
    @auth
        <header class="site-header">
            <div class="site-header-inner">
                <a class="brand" href="{{ url('/scan') }}" aria-label="FIL Products event portal">
                    <span class="brand-mark" aria-hidden="true">
                        <img class="brand-mark-image" src="{{ asset('images/image 2.png') }}" alt="">
                    </span>
                    <span class="brand-copy">
                        <strong>FIL Products</strong>
                        <small>Year-end celebration</small>
                    </span>
                </a>

                <nav class="primary-nav" aria-label="Main navigation">
                    <a class="nav-link" href="{{ url('/scan') }}" @if(request()->is('scan*')) aria-current="page" @endif>Check-in</a>
                    <a class="nav-link" href="{{ url('/employees') }}" @if(request()->is('employees*') || request()->is('tickets/*')) aria-current="page" @endif>Employees</a>
                    <a class="nav-link" href="{{ url('/raffle') }}" @if(request()->is('raffle*')) aria-current="page" @endif>Raffle</a>
                </nav>

                <div class="header-actions">
                    <span class="user-label">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ url('/logout') }}">
                        @csrf
                        <button class="button button-quiet button-small" type="submit">Log out</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    <main class="page-main @auth page-main-app @else page-main-auth @endauth">
        @if(session('ok'))
            <div class="notice notice-success" role="status">
                <span class="notice-mark" aria-hidden="true">✓</span>
                <p>{{ session('ok') }}</p>
            </div>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">
                <span class="notice-mark" aria-hidden="true">!</span>
                <p>{{ $errors->first() }}</p>
            </div>
        @endif
        @yield('content')
    </main>

    @auth
        <footer class="site-footer">
            <span>FIL Products</span>
            <span>Year-end celebration 2026</span>
        </footer>
    @endauth
</div>
</body>
</html>
