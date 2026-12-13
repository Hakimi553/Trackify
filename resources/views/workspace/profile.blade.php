@extends('layouts.app')

@section('title', 'My profile')
@section('breadcrumb', 'My profile')

@section('content')
<div class="page-heading-row">
    <div><p class="eyebrow">ACCOUNT SETTINGS</p><h1>My profile</h1><p class="page-subtitle">Update your personal details and password.</p></div>
</div>

<div class="profile-settings-grid">
    <section class="panel form-panel profile-settings-panel">
        <div class="panel-heading"><div><p class="eyebrow">PERSONAL DETAILS</p><h2>Profile information</h2></div><span class="panel-icon">✎</span></div>
        <p class="panel-intro">Your name and email are used across your Trackify account.</p>
        <form method="POST" action="{{ route('profile.update') }}" class="form-stack">
            @csrf
            @method('PUT')
            <label class="field-label" for="profile-name">Full name</label>
            <input class="text-input" id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="120" required autocomplete="name">
            @error('name')<span class="field-error">{{ $message }}</span>@enderror

            <label class="field-label" for="profile-email">Email address</label>
            <input class="text-input" id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" required autocomplete="email">
            @error('email')<span class="field-error">{{ $message }}</span>@enderror

            <label class="field-label" for="current-password-details">Current password <span class="optional">Required only to change your email</span></label>
            <input class="text-input" id="current-password-details" name="current_password" type="password" autocomplete="current-password">
            @error('current_password')<span class="field-error">{{ $message }}</span>@enderror

            <div class="profile-role-note"><span>ACCOUNT TYPE</span><strong>{{ ucfirst($user->role) }}</strong><small>Contact your project administrator if your account type is incorrect.</small></div>
            <button class="button button-primary" type="submit">Save profile details <span>→</span></button>
        </form>
    </section>

    <section class="panel form-panel profile-settings-panel">
        <div class="panel-heading"><div><p class="eyebrow">SECURITY</p><h2>Change password</h2></div><span class="panel-icon">⌑</span></div>
        <p class="panel-intro">Choose a password with at least 8 characters.</p>
        <form method="POST" action="{{ route('profile.password.update') }}" class="form-stack">
            @csrf
            @method('PUT')
            <label class="field-label" for="password-current">Current password</label>
            <input class="text-input" id="password-current" name="password_current" type="password" required autocomplete="current-password">
            @error('password_current')<span class="field-error">{{ $message }}</span>@enderror

            <label class="field-label" for="new-password">New password</label>
            <input class="text-input" id="new-password" name="password" type="password" minlength="8" required autocomplete="new-password">
            @error('password')<span class="field-error">{{ $message }}</span>@enderror

            <label class="field-label" for="password-confirmation">Confirm new password</label>
            <input class="text-input" id="password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">

            <button class="button button-primary" type="submit">Update password <span>→</span></button>
        </form>
    </section>
</div>
@endsection
