<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1b130f">
    <title>@yield('title', 'Élite Estates — Property, considered')</title>
    <meta name="description" content="@yield('meta_description', 'A considered collection of exceptional homes and private opportunities across the world’s most desirable addresses.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body_class')" data-display-currency="{{ app(\App\Support\CurrencyFormatter::class)->displayCurrency('USD') }}" data-locale="{{ app()->getLocale() }}">
    <div class="page-loader" aria-hidden="true"><span class="loader-mark">É</span><span class="loader-line"></span></div>
    <header class="site-header @yield('header_class')">
        <a class="brand" href="{{ route('home') }}" aria-label="Élite Estates home">
            <span class="brand-symbol">É</span>
            <span class="brand-copy"><b>ÉLITE</b><small>ESTATES</small></span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Open navigation" aria-expanded="false" data-nav-toggle>
            <span></span><span></span>
        </button>
        <nav class="main-nav" data-nav-menu>
            <a href="{{ route('properties.index') }}" @class(['is-active' => request()->routeIs('properties.*')])>{{ __('Properties') }}</a>
            <a href="{{ route('deals.index') }}" @class(['is-active' => request()->routeIs('deals.*')])>{{ __('Private deals') }}</a>
            <a href="{{ route('architecture.index') }}" @class(['is-active' => request()->routeIs('architecture.*')])>{{ __('Arché journal') }}</a>
            <a href="{{ route('investment.index') }}" @class(['is-active' => request()->routeIs('investment.*')])>{{ __('Intelligence') }}</a>
            @guest
                <a href="{{ route('account.settings') }}" @class(['is-active' => request()->routeIs('account.settings*')])>{{ __('Settings') }}</a>
            @endguest
            <a href="{{ route('properties.compare') }}">{{ __('Compare') }} <span class="nav-count">{{ auth()->check() ? auth()->user()->comparedProperties()->count() : 0 }}</span></a>
        </nav>
        <div class="header-actions">
            @auth
                <a class="header-settings" href="{{ route('account.settings') }}">{{ __('Settings') }}</a>
                <a class="header-account" href="{{ route('dashboard') }}"><span class="account-dot"></span> {{ auth()->user()->hasRole('admin') ? __('Dashboard') : __('My estate') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="header-signin" type="submit">{{ __('Sign out') }}</button></form>
            @else
                <a class="header-signin" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                <a class="button button-gold button-small" href="{{ route('register') }}">{{ __('Join Élite') }} <span>↗</span></a>
            @endauth
        </div>
    </header>

    @if (session('success') || session('error'))
        <div class="flash-stack" role="status" data-flash>
            @if (session('success'))<div class="flash flash-success">{{ session('success') }}<button type="button" aria-label="Dismiss" data-flash-close>×</button></div>@endif
            @if (session('error'))<div class="flash flash-error">{{ session('error') }}<button type="button" aria-label="Dismiss" data-flash-close>×</button></div>@endif
        </div>
    @endif
    @if ($errors->any())
        <div class="flash-stack" role="alert" data-flash><div class="flash flash-error">{{ $errors->first() }}<button type="button" aria-label="Dismiss" data-flash-close>×</button></div></div>
    @endif

    <main>@yield('content')</main>
    <footer class="site-footer">
        <div class="footer-top">
            <div class="footer-brand">
                <a class="brand brand-light" href="{{ route('home') }}"><span class="brand-symbol">É</span><span class="brand-copy"><b>ÉLITE</b><small>ESTATES</small></span></a>
                <p>A considered approach to exceptional property.<br>Independent by nature. International by design.</p>
            </div>
            <div class="footer-links"><span class="eyebrow">DISCOVER</span><a href="{{ route('properties.index') }}">{{ __('The collection') }}</a><a href="{{ route('deals.index') }}">{{ __('Private opportunities') }}</a><a href="{{ route('architecture.index') }}">{{ __('Arché journal') }}</a><a href="{{ route('investment.index') }}">Estatiq {{ __('Intelligence') }}</a></div>
            <div class="footer-links"><span class="eyebrow">THE ÉLITE EDIT</span><p>Notes on remarkable places,<br>delivered with intention.</p>
                <form class="newsletter-form" method="POST" action="{{ route('newsletter.subscribe') }}">@csrf<label class="sr-only" for="newsletter-email">Your email address</label><input id="newsletter-email" name="email" type="email" placeholder="Your email address" required><button aria-label="Subscribe" type="submit">↗</button></form>
            </div>
        </div>
        <div class="footer-bottom"><span>© {{ date('Y') }} Élite Estates. All rights reserved.</span><span>Private property, personally considered.</span><a href="{{ route('login') }}">{{ __('Client access') }}</a></div>
    </footer>
    <div class="elite-chatbot" data-chatbot>
        <button class="elite-chatbot-button" type="button" data-chatbot-toggle aria-expanded="false" aria-label="Open Élite property assistant"><span>É</span><i></i></button>
        <section class="elite-chatbot-panel" data-chatbot-panel hidden aria-label="Élite property assistant">
            <header><div><span class="eyebrow">PROPERTY ASSISTANT</span><strong>Élite Assistant</strong></div><button type="button" data-chatbot-close aria-label="Close assistant">×</button></header>
            <div class="elite-chatbot-messages" data-chatbot-messages>
                <div class="chat-message chat-message-assistant">How can I help?</div>
            </div>
            <div class="chatbot-suggestions" data-chatbot-suggestions>
                <button type="button" data-chat-suggestion="Find homes in Kosovo">Kosovo</button>
                <button type="button" data-chat-suggestion="Show me 3 bedroom homes">3 bedrooms</button>
                <button type="button" data-chat-suggestion="Show homes for rent">For rent</button>
            </div>
            <form class="elite-chatbot-form" data-chatbot-form>
                <label class="sr-only" for="elite-chatbot-input">Ask the property assistant</label>
                <input id="elite-chatbot-input" name="message" maxlength="2000" placeholder="Where would you like to live?" autocomplete="off" required>
                <button type="submit" aria-label="Send message">↗</button>
            </form>
        </section>
    </div>
    @stack('scripts')
</body>
</html>
