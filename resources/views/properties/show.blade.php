@extends('layouts.app')
@section('title', $property->title.' — Élite Estates')
@section('meta_description', $property->tagline ?? $property->title.' in '.$property->location->city)
@section('content')
@php
$moneyFormatter = app(\App\Support\CurrencyFormatter::class);
$displayCurrency = $moneyFormatter->displayCurrency($property->currency);
$isTourShowcase = $property->status === 'tour_showcase';
$coverImage = \Illuminate\Support\Str::startsWith($property->cover_image, ['http://', 'https://'])
    ? ($property->images->first()?->path ?? $property->cover_image)
    : \Illuminate\Support\Facades\Storage::url($property->cover_image);
@endphp
<div class="detail-crumb"><a href="{{ route('home') }}">Home</a><span>/</span><a href="{{ route('properties.index') }}">Properties</a><span>/</span><span>{{ $property->location->city }}</span></div>
<section class="detail-heading"><div><span class="eyebrow">{{ $property->category->name }} · {{ $property->location->city }}, {{ $property->location->country }}</span><h1>{{ $property->title }}</h1><p>{{ $property->tagline }}</p></div><div class="detail-heading-actions"><div class="detail-price">@if ($isTourShowcase)Price not provided<small>Tour showcase only · listing status unverified</small>@else @money($property->price, $property->currency)<small>{{ $property->purpose === 'rent' ? 'per year' : 'asking price' }}</small>@endif</div>
    @auth
        @unless ($isTourShowcase)
            <form method="POST" action="{{ route('properties.favorite', $property) }}">@csrf<button class="button button-outline" type="submit">{{ $isFavorite ? '♥ Saved to your estate' : '♡ Save this home' }}</button></form>
            <form method="POST" action="{{ route('properties.toggle-compare', $property) }}">@csrf<button class="button button-quiet" type="submit">{{ $isCompared ? '✓ In your comparison' : '⇄ Compare' }}</button></form>
        @endunless
    @else
        @unless ($isTourShowcase)<a class="button button-outline" href="{{ route('login') }}">Sign in to save this home</a>@endunless
    @endauth
</div></section>
<section class="gallery-wrap">
    <div class="gallery-main" data-gallery><img src="{{ $coverImage }}" alt="{{ $property->title }}" data-gallery-main data-currency="{{ $property->currency }}"><span class="gallery-count">01 <i>/</i> {{ str_pad((string) max(1, $property->images->count()), 2, '0', STR_PAD_LEFT) }}</span>
        @if($property->tour?->is_published && ($property->tour->external_url || $property->tour->scenes->isNotEmpty()))
            <button class="virtual-tour-button" type="button" data-open-tour>◉ <span>Take Virtual Tour</span></button>
        @endif
    </div>
    <div class="gallery-side">
        @if ($isTourShowcase)
            <button class="gallery-last" type="button" data-open-tour><img src="{{ $coverImage }}" alt="Matterport preview for {{ $property->title }}" loading="lazy"><span>OPEN 360° TOUR <i>↗</i></span></button>
        @else
            @foreach ($property->images->skip(1)->take(2) as $image)
                <button class="gallery-thumb" type="button" data-gallery-index="{{ $loop->iteration + 1 }}" data-gallery-image="{{ \Illuminate\Support\Str::startsWith($image->path, ['http://','https://']) ? $image->path : \Illuminate\Support\Facades\Storage::url($image->path) }}" aria-label="View property photo {{ $loop->iteration + 1 }}"><img src="{{ \Illuminate\Support\Str::startsWith($image->path, ['http://','https://']) ? $image->path : \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $image->caption ?? $property->title }}" loading="lazy"></button>
            @endforeach
            <button class="gallery-last" type="button" data-gallery-index="1" data-gallery-image="{{ $coverImage }}"><img src="{{ $coverImage }}" alt="View all photos of {{ $property->title }}" loading="lazy"><span>VIEW ALL PHOTOS <i>↗</i></span></button>
        @endif
    </div>
</section>
@if($property->tour?->is_published && ($property->tour->external_url || $property->tour->scenes->isNotEmpty()))
<div class="virtual-tour-modal" data-tour-modal hidden>
    <button class="virtual-tour-close" type="button" data-close-tour aria-label="Close virtual tour">×</button>
    <div class="virtual-tour-roombar"><span class="eyebrow">{{ $isTourShowcase ? '360° PUBLIC TOUR' : '360° PRIVATE TOUR' }}</span><strong data-tour-room-name>{{ $property->tour->scenes->first()?->name ?? ($isTourShowcase ? $property->title : 'Virtual tour') }}</strong></div>
    @if($property->tour->external_url)
        <iframe class="virtual-tour-iframe" src="{{ $property->tour->external_url }}" title="360 degree virtual tour of {{ $property->title }}" allowfullscreen></iframe>
    @else
        <div id="elite-tour-viewer" data-pannellum-viewer></div>
        @php
            $tourScenes = $property->tour->scenes->mapWithKeys(fn ($scene) => [
                (string) $scene->id => [
                    'title' => $scene->name,
                    'panorama' => \Illuminate\Support\Str::startsWith($scene->image, ['http://','https://']) ? $scene->image : \Illuminate\Support\Facades\Storage::url($scene->image),
                    'yaw' => $scene->yaw,
                    'pitch' => $scene->pitch,
                    'hfov' => $scene->hfov,
                ],
            ]);
        @endphp
        <script>window.eliteTourScenes = {{ \Illuminate\Support\Js::from($tourScenes) }}; window.eliteTourInitial = {{ \Illuminate\Support\Js::from((string) ($property->tour->initial_scene ?: $property->tour->scenes->first()?->id)) }}; window.eliteTourFloorPlan = {{ \Illuminate\Support\Js::from($property->tour->floor_plan_image ? (\Illuminate\Support\Str::startsWith($property->tour->floor_plan_image, ['http://','https://']) ? $property->tour->floor_plan_image : \Illuminate\Support\Facades\Storage::url($property->tour->floor_plan_image)) : null) }};</script>
    @endif
</div>
@endif
<div class="detail-layout">
    <div class="detail-main">
        @if ($isTourShowcase)
            <section class="detail-section detail-overview"><div class="detail-section-title"><span class="eyebrow">PUBLIC 3D TOUR · MATTERPORT</span><h2>Explore the <em>home in 3D.</em></h2></div>
                @if ($property->description && ! str_starts_with($property->description, 'This tour showcase features'))
                    <p class="detail-description">{{ $property->description }}</p>
                @endif
                <p class="detail-description">This page presents a public residential walkthrough titled “{{ $property->title }}.” It is a tour showcase, not a confirmed property listing. Price, exact address, specifications and current availability have not been independently verified.</p>
                <a class="text-link" href="{{ $property->tour->external_url }}" target="_blank" rel="noopener noreferrer">Open the original Matterport tour ↗</a>
            </section>
        @else
        <section class="detail-section detail-overview"><div class="detail-section-title"><span class="eyebrow">THE RESIDENCE · {{ $property->reference }}</span><h2>A home that feels <em>like nowhere else.</em></h2></div>
            <p class="detail-description">{{ $property->description }}</p>
            <div class="spec-grid"><div><span class="spec-icon">⌂</span><strong>{{ number_format($property->interior_sqm) }} <small>m²</small></strong><span>Interior</span></div><div><span class="spec-icon">▱</span><strong>{{ $property->bedrooms }} <small>rooms</small></strong><span>Bedrooms</span></div><div><span class="spec-icon">◒</span><strong>{{ $property->bathrooms }} <small>rooms</small></strong><span>Bathrooms</span></div><div><span class="spec-icon">◷</span><strong>{{ $property->year_built ?? '—' }}</strong><span>Year built</span></div></div>
        </section>
        <section class="detail-section amenities-section"><span class="eyebrow">CONSIDERED IN EVERY DETAIL</span><h2>Designed for <em>living well.</em></h2><div class="amenities-grid">@forelse ($property->amenities as $amenity)<span><i>✦</i>{{ $amenity->name }}</span>@empty<span><i>✦</i>Private, considered living</span>@endforelse</div></section>
        <section class="detail-section map-section"><span class="eyebrow">THE NEIGHBOURHOOD</span><h2>{{ $property->address }}, <em>{{ $property->location->city }}</em></h2><div class="location-map"><iframe title="Map showing {{ $property->address }}, {{ $property->location->city }}" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox={{ $property->longitude - .025 }},{{ $property->latitude - .018 }},{{ $property->longitude + .025 }},{{ $property->latitude + .018 }}&layer=mapnik&marker={{ $property->latitude }},{{ $property->longitude }}"></iframe></div><a class="text-link" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $property->latitude }}&mlon={{ $property->longitude }}#map=14/{{ $property->latitude }}/{{ $property->longitude }}">Explore the neighbourhood ↗</a></section>
        <section class="detail-section calculator-section"><span class="eyebrow">A MORE INFORMED DECISION</span><h2>Understand the <em>numbers.</em></h2><div class="calculator-tabs" role="tablist"><button class="calc-tab is-active" data-calc-tab="mortgage" type="button">Mortgage estimate</button><button class="calc-tab" data-calc-tab="investment" type="button">Rental yield</button></div>
            <div class="calc-panel is-active" data-calc-panel="mortgage"><div class="calc-inputs"><label class="field-label">Property price · {{ $displayCurrency }}<input type="number" min="0" step="10000" value="{{ (int) $moneyFormatter->convert($property->price, $property->currency) }}" data-mortgage-price data-currency="{{ $displayCurrency }}"></label><label class="field-label">Down payment <span data-down-percent-label>20%</span><input type="range" min="0" max="90" value="20" data-down-percent></label><label class="field-label">Interest rate · annual <span>Illustrative</span><input type="number" min="0" max="30" step="0.1" value="4.5" data-interest></label><label class="field-label">Loan term · years<input type="number" min="1" max="40" value="25" data-loan-term></label></div><div class="calc-result"><span>ESTIMATED MONTHLY PAYMENT</span><strong data-monthly-payment>{{ $displayCurrency }} —</strong><small>Illustrative estimate only. Not a lending offer.</small></div></div>
            <div class="calc-panel" data-calc-panel="investment"><div class="calc-inputs"><label class="field-label">Purchase price · {{ $displayCurrency }}<input type="number" min="0" value="{{ (int) $moneyFormatter->convert($property->price, $property->currency) }}" data-roi-price></label><label class="field-label">Monthly rental income · {{ $displayCurrency }}<input type="number" min="0" value="{{ (int) $moneyFormatter->convert($property->price * 0.003, $property->currency) }}" data-roi-rent></label><label class="field-label">Annual operating expenses · {{ $displayCurrency }}<input type="number" min="0" value="{{ (int) $moneyFormatter->convert($property->price * 0.01, $property->currency) }}" data-roi-expenses></label><label class="field-label">Initial costs · {{ $displayCurrency }}<input type="number" min="0" value="{{ (int) $moneyFormatter->convert($property->price * 0.05, $property->currency) }}" data-roi-costs></label></div><div class="calc-result"><span>ESTIMATED NET RENTAL YIELD</span><strong data-net-yield>—</strong><small>Illustrative estimate based on your inputs, not verified market data.</small></div></div>
        </section>
        @endif
    </div>
    <aside class="detail-aside">
        @if ($isTourShowcase)
            <div class="agent-card">
                <span class="eyebrow">TOUR SHOWCASE ONLY</span><h3>Listing status unverified</h3>
                <p>This residence is not presented as currently for sale or rent. No viewing requests or purchase enquiries are available for this showcase.</p>
                <a class="button button-outline button-full" href="{{ $property->tour->external_url }}" target="_blank" rel="noopener noreferrer">Visit Matterport ↗</a>
            </div>
        @else
        <div class="agent-card">
            @if ($property->agent)
                @php($agentPhoto = $property->agent->photo)
                <img class="agent-avatar" src="{{ $agentPhoto }}" alt="{{ $property->agent->user->name }}">
                <span class="eyebrow">YOUR PRIVATE ADVISOR</span><h3>{{ $property->agent->user->name }}</h3><p>{{ $property->agent->title }}<br>{{ $property->agent->office }}</p><span class="agent-rating">★★★★★ <i>{{ number_format($property->agent->rating, 1) }}</i></span>
            @else<span class="eyebrow">YOUR PRIVATE ADVISOR</span><h3>Élite Estates</h3><p>A private property advisor</p>@endif
            <a href="#inquiry-form" class="button button-dark button-full">Arrange a conversation <span>↗</span></a>
        </div>
        <div class="viewing-card">
            <span class="eyebrow">TIME WITH THE RESIDENCE</span><h3>Experience it <em>in person.</em></h3>
            @auth
                <form method="POST" action="{{ route('properties.viewings.store', $property) }}">@csrf
                    <label class="field-label">Preferred date & time<input name="requested_for" type="datetime-local" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}"></label>
                    <label class="field-label">A note for your advisor<textarea name="message" rows="2" maxlength="1500" placeholder="Share a preferred time or anything we should know."></textarea></label>
                    <button class="button button-outline button-full" type="submit">Request a private viewing <span>↗</span></button>
                </form>
            @else
                <p>Sign in to request a private appointment with an advisor.</p><a class="button button-outline button-full" href="{{ route('login') }}">Sign in to arrange a visit <span>↗</span></a>
            @endauth
        </div>
        <div class="inquiry-card" id="inquiry-form"><span class="eyebrow">A PRIVATE ENQUIRY</span><h3>Tell us what<br>you’re looking for.</h3>
            <form method="POST" action="{{ route('properties.inquiries.store', $property) }}">@csrf
                <label class="field-label">Your name<input name="name" required value="{{ auth()->user()->name ?? old('name') }}" placeholder="Name"></label>
                <label class="field-label">Email address<input name="email" type="email" required value="{{ auth()->user()->email ?? old('email') }}" placeholder="Email"></label>
                <label class="field-label">Phone <span>Optional</span><input name="phone" type="tel" placeholder="+44 20 0000 0000"></label>
                <label class="field-label">A note for our advisor<textarea name="message" rows="3" required placeholder="Share a little about what you have in mind.">{{ old('message') }}</textarea></label>
                <button class="button button-gold button-full" type="submit">Send private enquiry <span>↗</span></button>
            </form>
        </div>
        @auth
        <details class="portfolio-add"><summary>Add to investment portfolio <span>+</span></summary><form method="POST" action="{{ route('portfolio.properties.store', $property) }}">@csrf
            <p class="preference-note full-width">Portfolio amounts are entered in {{ $property->currency }}.</p>
            <label class="field-label">Purchase price · {{ $property->currency }}<input name="purchase_price" type="number" min="0" value="{{ (int) $property->price }}" required></label>
            <label class="field-label">Estimated value · {{ $property->currency }}<input name="current_value" type="number" min="0" value="{{ (int) $property->price }}" required></label>
            <label class="field-label">Monthly rental income<input name="monthly_rent" type="number" min="0" value="0"></label>
            <label class="field-label">Annual expenses<input name="annual_expenses" type="number" min="0" value="0"></label>
            <button class="button button-outline button-full" type="submit">Add to my estate</button>
        </form></details>
        @endauth
        @endif
    </aside>
</div>
@if (!$isTourShowcase && $similar->isNotEmpty())
<section class="section similar-section"><div class="section-heading"><div><span class="eyebrow">NEARBY, AND NOT TO BE MISSED</span><h2>More from <em>{{ $property->location->city }}.</em></h2></div><a href="{{ route('properties.index', ['q' => $property->location->city]) }}" class="text-link">Explore the city ↗</a></div><div class="property-grid property-grid-three">@foreach ($similar as $property) @include('components.property-card', ['property' => $property]) @endforeach</div></section>
@endif
@endsection
