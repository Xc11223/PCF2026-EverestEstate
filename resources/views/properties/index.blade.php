@extends('layouts.app')
@section('title', 'The property collection — Élite Estates')
@section('content')
<section class="page-hero page-hero-market"><div><span class="eyebrow">A PRIVATE COLLECTION · 06 DESTINATIONS</span><h1>Find a home<br>to <em>call your own.</em></h1><p>Exceptional residences, thoughtfully selected<br>and personally presented.</p></div></section>
<section class="marketplace">
    <aside class="filter-panel">
        <div class="filter-top"><span class="eyebrow">REFINE YOUR SEARCH</span><a href="{{ route('properties.index') }}">Reset</a></div>
        <form method="GET" action="{{ route('properties.index') }}" class="filters-form">
            <label class="field-label">Location<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="City, district, country"></label>
            <label class="field-label">I’m looking to<select name="purpose"><option value="">All intentions</option>@foreach (['buy' => 'Buy', 'rent' => 'Rent', 'investment' => 'Investment'] as $value => $label)<option value="{{ $value }}" @selected(($filters['purpose'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="field-label">Property type<select name="type"><option value="">Any type</option>@foreach ($categories as $category)<option value="{{ $category->name }}" @selected(($filters['type'] ?? '') === $category->name)>{{ $category->name }}</option>@endforeach</select></label>
            <div class="filter-pair"><label class="field-label">Min. price<input name="min_price" type="number" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="No min"></label><label class="field-label">Max. price<input name="max_price" type="number" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="No max"></label></div>
            <div class="filter-pair"><label class="field-label">Bedrooms<select name="bedrooms"><option value="">Any</option>@foreach (range(1, 7) as $number)<option value="{{ $number }}" @selected((string) ($filters['bedrooms'] ?? '') === (string) $number)>{{ $number }}+</option>@endforeach</select></label><label class="field-label">Bathrooms<select name="bathrooms"><option value="">Any</option>@foreach (range(1, 7) as $number)<option value="{{ $number }}" @selected((string) ($filters['bathrooms'] ?? '') === (string) $number)>{{ $number }}+</option>@endforeach</select></label></div>
            <label class="field-label">Minimum interior size<input name="min_size" type="number" min="0" value="{{ $filters['min_size'] ?? '' }}" placeholder="Any size · m²"></label>
            <button type="submit" class="button button-dark filter-submit">Show {{ $properties->total() }} properties <span>↗</span></button>
        </form>
        <div class="filter-note"><span>✦</span><p>Every home is personally reviewed by our local property advisors.</p></div>
    </aside>
    <div class="market-results">
        <div class="market-toolbar"><div><span class="eyebrow">THE ÉLITE COLLECTION</span><p><strong>{{ $properties->total() }}</strong> remarkable {{ Str::plural('home', $properties->total()) }} to discover</p></div>
            <form method="GET" action="{{ route('properties.index') }}" class="sort-form">
                @foreach (request()->except('sort', 'page') as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <label for="sort">Sort by</label><select id="sort" name="sort" data-auto-submit>@foreach (['newest' => 'Recently added', 'price_asc' => 'Price · low to high', 'price_desc' => 'Price · high to low', 'size_desc' => 'Largest first'] as $value => $label)<option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>@endforeach</select>
                <button class="view-toggle is-selected" type="button" aria-label="Grid view" data-view="grid">▦</button><button class="view-toggle" type="button" aria-label="List view" data-view="list">☰</button><button class="view-toggle" type="button" aria-label="Map view" data-view="map">⌖</button>
            </form>
        </div>
        @if ($properties->count())
            <div class="property-grid market-grid" data-property-grid>@foreach ($properties as $property) @include('components.property-card', ['property' => $property]) @endforeach</div>
            <div class="map-panel" data-map-panel hidden>
                <div class="map-panel-toolbar"><span data-visible-map-count>0 properties visible</span><button type="button" class="map-locate-button" data-map-locate>Locate results</button><button type="button" class="map-fullscreen-button" data-map-fullscreen>Fullscreen</button></div>
                <div data-leaflet-map aria-label="Map showing property locations"></div>
                <p class="map-caption">Map locations are approximate and for guidance only. © OpenStreetMap contributors.</p>
                <script>window.eliteListings = {{ \Illuminate\Support\Js::from($mapListings) }};</script>
            </div>
            <div class="pagination-wrap">{{ $properties->links() }}</div>
        @else
            <div class="empty-state"><span class="empty-mark">É</span><span class="eyebrow">A LITTLE TOO SPECIFIC?</span><h2>No homes found <em>this time.</em></h2><p>Try adjusting your filters. The right address may be just around the corner.</p><a class="button button-outline" href="{{ route('properties.index') }}">Clear all filters <span>↗</span></a></div>
        @endif
    </div>
</section>
@endsection
