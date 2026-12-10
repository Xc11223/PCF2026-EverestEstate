@php
    $image = \Illuminate\Support\Str::startsWith($property->cover_image, ['http://', 'https://'])
        ? $property->cover_image
        : \Illuminate\Support\Facades\Storage::url($property->cover_image);
@endphp
@php($isTourShowcase = $property->status === 'tour_showcase')
<article class="property-card reveal">
    <a class="property-card-image" href="{{ route('properties.show', $property) }}">
        <img src="{{ $image }}" alt="{{ $property->title }}" loading="lazy">
        <span class="property-card-label">{{ $isTourShowcase ? '360° TOUR SHOWCASE' : ($property->is_featured ? 'ÉLITE COLLECTION' : $property->category->name) }}</span>
        <span class="property-card-arrow" aria-hidden="true">↗</span>
    </a>
    <div class="property-card-body">
        <div class="property-card-heading"><div><p class="property-location">{{ $property->address ? $property->address.' · ' : '' }}{{ $property->location->city }}</p><h3><a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a></h3></div><div class="property-actions">
            @if (!$isTourShowcase)
            @auth
                <form method="POST" action="{{ route('properties.favorite', $property) }}">@csrf<button class="icon-button" aria-label="Save {{ $property->title }}" title="Save property" type="submit">♡</button></form>
                <form method="POST" action="{{ route('properties.toggle-compare', $property) }}">@csrf<button class="icon-button" aria-label="Compare {{ $property->title }}" title="Add to comparison" type="submit">⇄</button></form>
            @else
                <a class="icon-button" href="{{ route('login') }}" aria-label="Sign in to save property" title="Sign in to save">♡</a>
            @endauth
            @endif
        </div></div>
        @if ($isTourShowcase)
            <div class="property-card-meta"><span>Residential Matterport walkthrough</span><span>Listing facts unverified</span></div>
            <div class="property-card-price"><strong>Price not provided</strong><span>Tour showcase only</span></div>
        @else
            <div class="property-card-meta"><span>{{ $property->bedrooms }} beds <i>·</i> {{ $property->bathrooms }} baths</span><span>{{ number_format($property->interior_sqm) }} m²</span></div>
            <div class="property-card-price"><strong>@money($property->price, $property->currency)</strong><span>{{ ucfirst($property->purpose) }}</span></div>
        @endif
    </div>
</article>
