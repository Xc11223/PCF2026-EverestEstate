@extends('layouts.app')
@section('title', __('Account settings').' — Élite Estates')
@section('content')
<section class="dashboard-shell">
    <div class="dashboard-hero"><div class="dashboard-hero-inner"><div><span class="eyebrow">{{ __('YOUR PRIVATE ACCOUNT') }}</span><h1>{{ __('Account') }} <em>{{ __('settings.') }}</em></h1><p>{{ __('Keep your details current, and your preferences your own.') }}</p></div></div></div>
    <nav class="dashboard-nav"><a href="{{ route('dashboard') }}">{{ __('Overview') }}</a><a class="is-active" href="{{ route('account.settings') }}">{{ __('Settings') }}</a><a href="{{ route('properties.index') }}">{{ __('Discover homes') }}</a></nav>
    <div class="dashboard-content"><div class="dashboard-two-col">
        <section class="dashboard-panel"><div class="dashboard-block-heading"><div><span class="eyebrow">{{ __('YOUR DETAILS') }}</span><h2>{{ __('Personal information.') }}</h2></div></div>
            <form class="dashboard-form" method="POST" action="{{ route('account.settings.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
                <label class="field-label">{{ __('Full name') }}<input name="name" value="{{ old('name', $user->name) }}" required></label>
                <label class="field-label">{{ __('Email address') }}<input name="email" type="email" value="{{ old('email', $user->email) }}" required></label>
                <label class="field-label">{{ __('Phone number') }}<input name="phone" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="+1 212 555 0100"></label>
                <label class="field-label">{{ __('Profile photograph') }}<input class="file-input" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"><span>JPEG, PNG or WebP · up to 4 MB</span></label>
                <label class="field-label">{{ __('Display language') }}<select name="language" required>@foreach (config('languages.options') as $code => $label)<option value="{{ $code }}" @selected(old('language', data_get($user->preferences, 'language', 'en')) === $code)>{{ $label }}</option>@endforeach</select></label>
                <label class="field-label">{{ __('Display currency') }}<select name="currency" required>@foreach (config('currencies.options') as $code => $label)<option value="{{ $code }}" @selected(old('currency', data_get($user->preferences, 'currency', 'local')) === $code)>{{ $code === 'local' ? __($label) : $code.' · '.$label }}</option>@endforeach</select></label>
                <p class="preference-note full-width">{{ __('Currency conversions use indicative demo rates, not live exchange quotes.') }}</p>
                <label class="checkbox-row full-width"><input name="deal_notifications" type="checkbox" value="1" @checked(data_get($user->preferences, 'deal_notifications', true))> {{ __('Notify me about private opportunities and price changes') }}</label>
                <label class="checkbox-row full-width"><input name="property_notifications" type="checkbox" value="1" @checked(data_get($user->preferences, 'property_notifications', true))> {{ __('Let me know when homes match my interests') }}</label>
                <button class="button button-gold" type="submit">{{ __('Save account details') }} <span>↗</span></button>
            </form>
        </section>
        <section class="dashboard-panel"><div class="dashboard-block-heading"><div><span class="eyebrow">{{ __('ACCOUNT SECURITY') }}</span><h2>{{ __('Change password.') }}</h2></div></div>
            <form class="dashboard-form" method="POST" action="{{ route('account.password.update') }}">@csrf @method('PUT')
                <label class="field-label full-width">{{ __('Current password') }}<input name="current_password" type="password" autocomplete="current-password" required></label>
                <label class="field-label full-width">{{ __('New password') }}<input name="password" type="password" autocomplete="new-password" required></label>
                <label class="field-label full-width">{{ __('Confirm new password') }}<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
                <button class="button button-outline" type="submit">{{ __('Update password') }} <span>↗</span></button>
            </form>
        </section>
    </div></div>
</section>
@endsection
