<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Social') · Anyam</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: #17231d; background: #f5f7f4; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #26734d; text-decoration: none; }
        a:hover { text-decoration: underline; }
        button, input, textarea { font: inherit; }
        button, .button { border: 0; border-radius: 10px; padding: 10px 15px; background: #26734d; color: white; font-weight: 650; cursor: pointer; }
        button:hover, .button:hover { background: #1d5e3d; color: white; text-decoration: none; }
        .button.secondary, button.secondary { background: #e7eee8; color: #245c3e; }
        .button.danger, button.danger { background: #fff0ed; color: #a53d2b; }
        .topbar { background: white; border-bottom: 1px solid #e3e9e3; }
        .topbar-inner { max-width: 1000px; margin: auto; padding: 15px 20px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .brand { color: #174b31; font-size: 22px; font-weight: 800; letter-spacing: -.04em; }
        .nav { display: flex; align-items: center; gap: 18px; }
        .nav form { margin: 0; }
        .page { max-width: 760px; margin: 32px auto; padding: 0 18px 48px; }
        .card { background: white; border: 1px solid #e3e9e3; border-radius: 16px; padding: 22px; margin-bottom: 16px; box-shadow: 0 5px 20px #173e1d08; }
        .card h1, .card h2, .card h3 { margin-top: 0; }
        .muted { color: #718078; font-size: 14px; }
        .field { display: block; margin: 14px 0; }
        .field label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 650; }
        .field input, .field textarea { width: 100%; padding: 11px 12px; border: 1px solid #d5dfd6; border-radius: 10px; background: #fbfcfb; }
        .field textarea { min-height: 100px; resize: vertical; }
        .errors { color: #a53d2b; margin: 8px 0; }
        .notice { padding: 12px 15px; border-radius: 10px; background: #e7f3e9; margin-bottom: 16px; color: #245c3e; }
        .post-head, .post-actions, .profile-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .post-body { white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.6; margin: 16px 0; }
        .post-actions { justify-content: flex-start; }
        .comment { border-top: 1px solid #edf0ed; padding: 12px 0 0; margin-top: 12px; }
        .comment p { margin: 5px 0; }
        .inline { display: inline-flex; gap: 8px; align-items: center; }
        .inline button { padding: 8px 11px; }
        .avatar { width: 68px; height: 68px; object-fit: cover; border-radius: 50%; background: #e5eee7; }
        details { margin-top: 14px; }
        details summary { color: #718078; cursor: pointer; font-size: 13px; }
        .pagination { display: flex; justify-content: space-between; padding: 12px 4px; }
        .hero { text-align: center; padding: 72px 28px; }
        .hero h1 { font-size: clamp(38px, 8vw, 66px); line-height: 1.05; letter-spacing: -.06em; margin: 0 0 15px; color: #174b31; }
        .hero p { color: #64746a; font-size: 18px; max-width: 520px; margin: 0 auto 25px; }
        @media (max-width: 540px) { .topbar-inner { padding: 13px 15px; } .nav { gap: 10px; } .page { margin-top: 20px; } .card { padding: 18px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ auth()->check() ? route('feed') : route('home') }}">anyam social</a>
            <nav class="nav">
                @auth
                    <a href="{{ route('feed') }}">Feed</a>
                    <a href="{{ route('users.show', auth()->user()) }}">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="secondary" type="submit">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a class="button" href="{{ route('register') }}">Join</a>
                @endauth
            </nav>
        </div>
    </header>
    <main class="page">
        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
