@php
    $property = $deal->property;
    $image = \Illuminate\Support\Str::startsWith($property->cover_image, ['http://', 'https://'])
        ? $property->cover_image
        : \Illuminate\Support\Facades\Storage::url($property->cover_image);
    $saving = max(0, round((1 - $deal->asking_price / max(1, $deal->original_price)) * 100));
@endphp
<article class="deal-card reveal">
    <a class="deal-image" href="{{ route('properties.show', $property) }}"><img src="{{ $image }}" alt="{{ $property->title }}" loading="lazy"><span class="deal-ribbon">{{ $saving }}% below original</span><span class="property-card-arrow">↗</span></a>
    <div class="deal-card-copy"><p class="property-location">{{ $property->location->city }} · {{ $property->location->country }}</p><h3><a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a></h3>
        <div class="deal-pricing"><span>@money($deal->asking_price, $property->currency)</span><del>@money($deal->original_price, $property->currency)</del></div>
        <div class="deal-bottom"><span>{{ $property->bedrooms }} beds · {{ number_format($property->interior_sqm) }} m²</span>
            @auth <form method="POST" action="{{ route('deals.save', $deal) }}">@csrf<button class="text-link" type="submit">Save opportunity ↗</button></form>
            @else <a class="text-link" href="{{ route('login') }}">Discover ↗</a>@endauth
        </div>
    </div>
</article>
