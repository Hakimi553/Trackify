@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
<div class="auth-card">
    <div class="auth-heading"><p class="eyebrow">GET STARTED</p><h2>Create your account</h2><p>Join your course workspace or set one up for your class.</p></div>
    @if($errors->any())<div class="form-alert">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('register.store') }}" class="form-stack">
        @csrf
        <label class="field-label" for="name">Full name</label>
        <input class="text-input" id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Your name" required autocomplete="name">
        <label class="field-label" for="email">Email address</label>
        <input class="text-input" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@university.edu" required autocomplete="email">
        <label class="field-label" for="role">I am a</label>
        <select class="text-input" id="role" name="role" required>
            <option value="student" @selected(old('role', 'student') === 'student')>Student</option>
            <option value="lecturer" @selected(old('role') === 'lecturer')>Lecturer</option>
        </select>
        <label class="field-label" for="password">Password</label>
        <input class="text-input" id="password" name="password" type="password" placeholder="At least 8 characters" required autocomplete="new-password">
        <label class="field-label" for="password_confirmation">Confirm password</label>
        <input class="text-input" id="password_confirmation" name="password_confirmation" type="password" placeholder="Enter your password again" required autocomplete="new-password">
        <button class="button button-primary button-wide" type="submit">Create account <span>→</span></button>
    </form>
    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
