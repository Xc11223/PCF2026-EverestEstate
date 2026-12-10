<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1b130f">
    <title>Welcome to Élite Estates</title>
    <meta name="description" content="Sign in, create your private account, or browse exceptional residences as a guest.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="entry-body">
    <main class="entry-screen">
        <div class="entry-backdrop" aria-hidden="true"></div>
        <div class="entry-container">
            <header class="entry-header">
                <a class="brand" href="{{ route('entry') }}" aria-label="Élite Estates welcome">
                    <span class="brand-symbol">É</span>
                    <span class="brand-copy"><b>ÉLITE</b><small>ESTATES</small></span>
                </a>
                <span class="entry-header-note">INDEPENDENT BY NATURE · INTERNATIONAL BY DESIGN</span>
            </header>
            <div class="entry-grid">
                <section class="entry-intro" aria-labelledby="entry-title">
                    <span class="eyebrow"><span class="eyebrow-line"></span> A MORE CONSIDERED PROPERTY EXPERIENCE</span>
                    <h1 id="entry-title">Find your place<br>in the <em>extraordinary.</em></h1>
                    <p>Exceptional homes. Remarkable addresses.<br>A world of possibility, personally presented.</p>
                </section>
                <section class="entry-card" aria-labelledby="entry-choice-title">
                    <span class="eyebrow">WELCOME TO ÉLITE ESTATES</span>
                    <h2 id="entry-choice-title">How would you like to continue?</h2>
                    <p>Sign in to return to your private collection, or create an account to make it yours.</p>
                    <div class="entry-actions">
                        <a class="button button-gold" href="{{ route('login') }}">Sign in <span>↗</span></a>
                        <a class="button button-outline" href="{{ route('register') }}">Create an account <span>↗</span></a>
                    </div>
                    <a class="entry-guest" href="{{ route('home') }}"><span>Browse as Guest</span><span aria-hidden="true">↗</span></a>
                    <small class="entry-guest-note">Explore the collection without an account.</small>
                </section>
            </div>
            <footer class="entry-footer">
                <span>© {{ date('Y') }} Élite Estates</span>
                <span>Private residences · Personally considered</span>
            </footer>
        </div>
    </main>
</body>
</html>
