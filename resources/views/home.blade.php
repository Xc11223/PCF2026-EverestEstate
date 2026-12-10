@extends('layouts.app')
@section('title', 'Élite Estates — Property, considered')
@section('header_class', 'header-overlay')
@section('content')
<section class="hero">
    <div class="hero-image" data-parallax></div>
    <div class="hero-shade"></div>
    <div class="hero-content">
        <span class="eyebrow hero-eyebrow"><span class="eyebrow-line"></span> A PRIVATE COLLECTION · EST. 1998</span>
        <h1>Find your place<br>in the <em>extraordinary.</em></h1>
        <p>Exceptional homes. Remarkable addresses.<br>A more considered way to find the one.</p>
        <a href="{{ route('properties.index') }}" class="button button-outline-light">Explore the collection <span>↗</span></a>
    </div>
    <div class="hero-caption"><span>PALM JUMEIRAH · DUBAI</span><span>25°06' N&nbsp; 55°08' E</span></div>
    <div class="hero-scroll"><span>SCROLL TO DISCOVER</span><i></i></div>
</section>

<section class="search-band">
    <div class="search-intro"><span class="eyebrow">THE RIGHT ADDRESS, FOUND</span><h2>Begin your search.</h2></div>
    <form class="search-form" method="GET" action="{{ route('properties.index') }}">
        <label><span>I'm looking to</span><select name="purpose"><option value="">Any intention</option><option value="buy">Buy</option><option value="rent">Rent</option><option value="investment">Invest</option></select></label>
        <label class="search-location"><span>Where in the world</span><input name="q" placeholder="City, neighbourhood or address"></label>
        <label><span>Property type</span><select name="type"><option value="">Every kind of home</option>@foreach ($categories as $category)<option value="{{ $category->name }}">{{ $category->name }}</option>@endforeach</select></label>
        <button class="button button-dark" type="submit">Find a home <span>↗</span></button>
    </form>
</section>

<section class="section section-featured">
    <div class="section-heading reveal"><div><span class="eyebrow">SELECTED WITH INTENTION</span><h2>Homes with a <em>point of view.</em></h2></div><a class="text-link" href="{{ route('properties.index') }}">View all properties <span>↗</span></a></div>
    <div class="property-grid property-grid-three">
        @foreach ($featured->take(3) as $property) @include('components.property-card', ['property' => $property]) @endforeach
    </div>
</section>

<section class="manifesto">
    <div class="manifesto-image"><img src="{{ $locations->first()?->image }}" alt="Modern architecture framed by landscape" loading="lazy"></div>
    <div class="manifesto-copy reveal"><span class="eyebrow">MORE THAN A PLACE TO LIVE</span><h2>Some places<br>simply <em>feel like</em><br>they were waiting<br>for you.</h2><p>We look beyond the address. It’s the morning light, the quiet corners, the way a home opens itself to the world outside. That’s where a search begins.</p><a class="text-link" href="{{ route('architecture.index') }}">The Arché journal <span>↗</span></a></div>
    <span class="manifesto-note">A MORE PERSONAL WAY TO FIND HOME — ÉLITE ESTATES</span>
</section>

<section class="section destinations-section">
    <div class="section-heading reveal"><div><span class="eyebrow">A WORLD OF POSSIBILITY</span><h2>Remarkable places.<br><em>Remarkable homes.</em></h2></div><p>Six cities, six distinct ways<br>to call the world home.</p></div>
    <div class="destination-grid">
        @foreach ($locations as $location)
            <a class="destination-card reveal" href="{{ route('properties.index', ['q' => $location->city]) }}">
                <img src="{{ $location->image }}" alt="Architecture in {{ $location->city }}" loading="lazy">
                <span class="destination-overlay"></span><span class="destination-label"><small>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ $location->properties_count }} HOMES</small><strong>{{ $location->city }}</strong><span>{{ $location->country }} <i>↗</i></span></span>
            </a>
        @endforeach
    </div>
</section>

@if ($deals->isNotEmpty())
<section class="section deals-section">
    <div class="section-heading reveal"><div><span class="eyebrow">A MOMENT WORTH NOTICING</span><h2>Private <em>opportunities.</em></h2></div><a class="text-link" href="{{ route('deals.index') }}">Discover every opportunity <span>↗</span></a></div>
    <div class="deal-grid">@foreach ($deals as $deal) @include('components.deal-card', ['deal' => $deal]) @endforeach</div>
</section>
@endif

<section class="section journal-section">
    <div class="section-heading reveal"><div><span class="eyebrow">ARCHÉ · THE JOURNAL</span><h2>Architecture with <em>meaning.</em></h2></div><a class="text-link" href="{{ route('architecture.index') }}">Enter the journal <span>↗</span></a></div>
    <div class="story-grid">
        @foreach ($stories as $story)
        <a class="story-card reveal" href="{{ route('properties.show', $story->property) }}">
            <div class="story-image"><img src="{{ $story->cover_image }}" alt="{{ $story->title }}" loading="lazy"><span>0{{ $loop->iteration }}</span></div>
            <div class="story-copy"><span class="eyebrow">{{ $story->eyebrow }}</span><h3>{{ $story->title }}</h3><p>{{ $story->excerpt }}</p><span class="text-link">Read the story ↗</span></div>
        </a>
        @endforeach
    </div>
</section>

<section class="section recent-section">
    <div class="section-heading reveal"><div><span class="eyebrow">FRESH TO THE COLLECTION</span><h2>Just <em>arrived.</em></h2></div><a class="text-link" href="{{ route('properties.index', ['sort' => 'newest']) }}">See what’s new <span>↗</span></a></div>
    <div class="property-grid property-grid-four">@foreach ($recent as $property) @include('components.property-card', ['property' => $property]) @endforeach</div>
</section>

<section class="intelligence-strip"><div><span class="eyebrow">ESTATIQ · PROPERTY, IN PERSPECTIVE</span><h2>Consider the <em>whole picture.</em></h2><p>Explore illustrative rental scenarios, mortgage estimates and live listing snapshots from our collection.</p></div><a class="button button-outline" href="{{ route('investment.index') }}">Open investment intelligence <span>↗</span></a></section>

<section class="advisor-cta">
    <div><span class="eyebrow">GOOD THINGS BEGIN WITH A CONVERSATION</span><h2>We’ll help you<br><em>find your place.</em></h2></div>
    <a href="{{ route('properties.index') }}" class="button button-gold">Meet your next home <span>↗</span></a>
</section>
@endsection
