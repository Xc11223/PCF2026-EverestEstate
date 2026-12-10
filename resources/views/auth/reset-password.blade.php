@extends('layouts.app')
@section('title', 'Choose a new password — Élite Estates')
@section('content')
<section class="auth-shell"><div class="auth-art"><span class="eyebrow">A NEW BEGINNING</span><h2>Your account,<br><em>reimagined.</em></h2><p>Choose a new, secure password to continue your property search.</p></div><div class="auth-panel"><span class="eyebrow">ACCOUNT RECOVERY</span><h1>New password.</h1>
    <form class="auth-form" method="POST" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label class="field-label">Email address<input name="email" type="email" value="{{ old('email', $email) }}" required></label><label class="field-label">New password<input name="password" type="password" autocomplete="new-password" required></label><label class="field-label">Confirm new password<input name="password_confirmation" type="password" autocomplete="new-password" required></label><button class="button button-gold button-full" type="submit">Set new password <span>↗</span></button></form>
</div></section>
@endsection
