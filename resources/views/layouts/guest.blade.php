<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Welcome') · Trackify</title>
    <link rel="stylesheet" href="{{ asset('css/trackify.css') }}">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-intro">
            <a class="brand brand-light" href="{{ route('login') }}"><span class="brand-mark">T</span><span>trackify</span></a>
            <div class="auth-intro-copy">
                <p class="eyebrow eyebrow-light">GROUP WORK, MADE CLEAR</p>
                <h1>Good teamwork<br>should be visible.</h1>
                <p>Keep course work organized and make every contribution easier to understand.</p>
                <div class="intro-note"><span class="intro-dot"></span> One shared space for students and lecturers</div>
            </div>
            <div class="auth-footer">A clearer way to work together.</div>
        </section>
        <section class="auth-panel">
            @yield('content')
        </section>
    </main>
</body>
</html>
