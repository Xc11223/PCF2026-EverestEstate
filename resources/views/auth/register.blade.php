@extends('layouts.app')
@section('title', 'Join Élite Estates')
@section('content')
<section class="auth-shell">
    <div class="auth-art"><span class="eyebrow">A MORE PERSONAL PROPERTY EXPERIENCE</span><h2>Make room<br>for the <em>exceptional.</em></h2><p>Save the places that move you. Meet the people who know them best.</p></div>
    <div class="auth-panel"><span class="eyebrow">YOUR PRIVATE ACCOUNT</span><h1>Join Élite.</h1><p>Create an account to save homes, compare your shortlist and arrange a private viewing.</p>
        <form class="auth-form" method="POST" action="{{ route('register.store') }}">@csrf
            <label class="field-label">Your name<input name="name" value="{{ old('name') }}" placeholder="Full name" autocomplete="name" required></label>
            <label class="field-label">Email address<input name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required></label>
            <label class="field-label">Create a password<input name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" required></label>
            <label class="field-label">Confirm your password<input name="password_confirmation" type="password" placeholder="Enter your password again" autocomplete="new-password" required></label>
            <button type="submit" class="button button-gold button-full">Create my account <span>↗</span></button>
        </form>
        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</section>
@endsection
