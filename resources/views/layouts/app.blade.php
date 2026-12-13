<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Workspace') · Trackify</title>
    <link rel="stylesheet" href="{{ asset('css/trackify.css') }}">
</head>
<body class="app-page">
    @php($isLecturer = auth()->user()->role === 'lecturer')
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">T</span><span>trackify</span></a>
            <div class="workspace-label">WORKSPACE</div>
            <div class="role-chip"><span class="role-dot {{ $isLecturer ? 'role-dot-lecturer' : '' }}"></span>{{ $isLecturer ? 'Lecturer account' : 'Student account' }}</div>

            <nav class="side-nav" aria-label="Main navigation">
                <div class="nav-caption">OVERVIEW</div>
                @if($isLecturer)
                    <a class="nav-link {{ request()->routeIs('lecturer.dashboard') ? 'active' : '' }}" href="{{ route('lecturer.dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
                    <a class="nav-link {{ request()->routeIs('lecturer.courses.*', 'lecturer.assignments.*') ? 'active' : '' }}" href="{{ route('lecturer.courses.index') }}"><span class="nav-icon">▤</span>Courses & assignments</a>
                    <div class="nav-caption nav-caption-spaced">ASSESSMENT</div>
                    <a class="nav-link {{ request()->routeIs('lecturer.tasks') ? 'active' : '' }}" href="{{ route('lecturer.tasks') }}"><span class="nav-icon">☷</span>Assignment monitor</a>
                    <a class="nav-link {{ request()->routeIs('lecturer.reports') ? 'active' : '' }}" href="{{ route('lecturer.reports') }}"><span class="nav-icon">▥</span>Contribution reports <span class="nav-soon">SOON</span></a>
                @else
                    <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active' : '' }}" href="{{ route('student.dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
                    <a class="nav-link {{ request()->routeIs('student.groups', 'student.courses.show') ? 'active' : '' }}" href="{{ route('student.groups') }}"><span class="nav-icon">♧</span>Group workspace</a>
                    <a class="nav-link {{ request()->routeIs('student.tasks', 'student.assignments.*') ? 'active' : '' }}" href="{{ route('student.tasks') }}"><span class="nav-icon">☷</span>My tasks</a>
                    <div class="nav-caption nav-caption-spaced">ASSESSMENT</div>
                    <a class="nav-link {{ request()->routeIs('student.evaluations') ? 'active' : '' }}" href="{{ route('student.evaluations') }}"><span class="nav-icon">✧</span>Peer evaluation <span class="nav-soon">SOON</span></a>
                    <a class="nav-link {{ request()->routeIs('student.contributions') ? 'active' : '' }}" href="{{ route('student.contributions') }}"><span class="nav-icon">▥</span>My contributions <span class="nav-soon">SOON</span></a>
                @endif
            </nav>

            <div class="sidebar-bottom">
                <a class="profile-row profile-link" href="{{ route('profile.edit') }}" aria-label="Edit profile for {{ auth()->user()->name }}" title="Edit profile">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="profile-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                    <span class="profile-link-arrow" aria-hidden="true">↗</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">↗ <span>Sign out</span></button></form>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar"><div class="mobile-brand"><span class="brand-mark">T</span> trackify</div><div class="breadcrumb">Workspace <span>/</span> @yield('breadcrumb', 'Dashboard')</div><div class="topbar-right"><span class="topbar-date">{{ now()->format('D, d M') }}</span><span class="avatar avatar-small">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span></div></header>
            <div class="page-content">
                @if(session('success'))<div class="flash flash-success">{{ session('success') }}</div>@endif
                @if(session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
                @yield('content')
            </div>
            <footer class="page-footer">Trackify <span>·</span> Group work, made clear</footer>
        </main>
    </div>
</body>
</html>
