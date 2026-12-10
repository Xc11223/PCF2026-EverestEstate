@extends('layouts.app')
@section('title', 'Reset your password — Élite Estates')
@section('content')
<section class="auth-shell"><div class="auth-art"><span class="eyebrow">YOUR ACCOUNT, SECURELY YOURS</span><h2>A little help<br>getting <em>back in.</em></h2><p>We’ll send a secure password reset link to the email address associated with your account.</p></div><div class="auth-panel"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>Reset password.</h1><p>Enter your account email and we’ll send you a secure reset link.</p>
    <form class="auth-form" method="POST" action="{{ route('password.email') }}">@csrf<label class="field-label">Email address<input name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus></label><button class="button button-gold button-full" type="submit">Send reset link <span>↗</span></button></form>
</div></section>
@endsection
