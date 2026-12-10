@extends('layouts.app')
@section('title', 'Sign in — Élite Estates')
@section('content')
<section class="auth-shell">
    <div class="auth-art"><span class="eyebrow">YOUR PRIVATE COLLECTION</span><h2>A world of<br><em>possibility.</em></h2><p>Your saved homes, private opportunities and dedicated property advisors, all in one place.</p></div>
    <div class="auth-panel"><span class="eyebrow">WELCOME BACK</span><h1>Sign in.</h1><p>Your next chapter is waiting for you.</p>
        <form class="auth-form" method="POST" action="{{ route('login.store') }}">@csrf
            <label class="field-label">Email address<input name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus></label>
            <label class="field-label">Password<input name="password" type="password" placeholder="Your password" autocomplete="current-password" required></label>
            <label class="checkbox-row"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit" class="button button-gold button-full">Sign in to your estate <span>↗</span></button>
        </form>
        <p class="auth-switch"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p class="auth-switch">New to Élite Estates? <a href="{{ route('register') }}">Create your private account</a></p>
        @if (app()->environment('local'))
            <div class="demo-access"><span class="eyebrow">DEVELOPMENT ACCESS</span><p>Admin: admin@elite.test · Agent: agent1@elite.test · Client: client@elite.test</p><p>Password for all demo accounts: <code>password</code></p></div>
        @endif
    </div>
</section>
@endsection
