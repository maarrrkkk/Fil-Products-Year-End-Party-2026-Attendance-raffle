@extends('layout')
@section('title', 'Staff sign in | FIL Products')
@section('content')
<div class="login-brand">
    <span class="brand-mark" aria-hidden="true">
        <img class="brand-mark-image" src="{{ asset('images/image 2.png') }}" alt="">
    </span>
    <span class="login-brand-copy">
        <strong>FIL Products</strong>
        <small>Year-end celebration 2026</small>
    </span>
</div>
<section class="login-card">
    <span class="eyebrow">Staff portal</span>
    <h1>Welcome back</h1>
    <p class="intro">Sign in to manage check-in, employees, and the raffle.</p>
    <form method="post" action="{{ url('/login') }}" class="form-stack">
        @csrf
        <div class="field">
            <label for="email">Work email</label>
            <input id="email" type="email" name="email" placeholder="you@company.com" autocomplete="username" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
        </div>
        <button class="button" type="submit">Sign in</button>
    </form>
</section>
<p class="login-footnote">Authorized staff only · FIL Products event team</p>
@endsection
