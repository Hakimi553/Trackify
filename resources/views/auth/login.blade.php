@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<div class="auth-card">
    <div class="auth-heading"><p class="eyebrow">WELCOME BACK</p><h2>Sign in to Trackify</h2><p>Pick up where your group left off.</p></div>
    @if($errors->any())<div class="form-alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('login.store') }}" class="form-stack">
        @csrf
        <label class="field-label" for="email">Email address</label>
        <input class="text-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@university.edu" required autofocus autocomplete="email">
        <div class="field-heading"><label class="field-label" for="password">Password</label></div>
        <input class="text-input" id="password" name="password" type="password" placeholder="Enter your password" required autocomplete="current-password">
        <label class="check-label"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="button button-primary button-wide" type="submit">Sign in <span>→</span></button>
    </form>
    <p class="auth-switch">New to Trackify? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
