@extends('layouts.app')
@section('title', 'Compare residences — Élite Estates')
@section('content')
<section class="page-hero page-hero-short"><div><span class="eyebrow">SIDE BY SIDE · A CLEARER PERSPECTIVE</span><h1>Consider your <em>options.</em></h1><p>Compare the details that matter to you.</p></div></section>
<section class="compare-section">
@if ($properties->isNotEmpty())
    <div class="compare-actions"><button class="button button-quiet button-small" type="button" data-compare-confirm data-compare-action="{{ route('properties.clear-compare') }}" data-compare-message="Are you sure you want to clear all?">Clear all</button></div>
    <div class="compare-scroll"><table class="compare-table"><thead><tr><th>THE DETAILS</th>@foreach ($properties as $property)<th><div class="compare-image"><img src="{{ $property->cover_image }}" alt="{{ $property->title }}"><button class="compare-remove-button" type="button" data-compare-confirm data-compare-action="{{ route('properties.remove-compare', $property) }}" data-compare-message="Are you sure you want to remove {{ $property->title }}?" aria-label="Remove {{ $property->title }}">−</button></div><span class="eyebrow">{{ $property->location->city }}</span><h3><a href="{{ route('properties.show', $property) }}">{{ $property->title }}</a></h3></th>@endforeach</tr></thead><tbody>
        <tr><th>Asking price</th>@foreach ($properties as $property)<td><strong>@money($property->price, $property->currency)</strong></td>@endforeach</tr>
        <tr><th>Location</th>@foreach ($properties as $property)<td>{{ $property->address }}, {{ $property->location->city }}</td>@endforeach</tr>
        <tr><th>Interior</th>@foreach ($properties as $property)<td>{{ number_format($property->interior_sqm) }} m²</td>@endforeach</tr>
        <tr><th>Bedrooms</th>@foreach ($properties as $property)<td>{{ $property->bedrooms }}</td>@endforeach</tr>
        <tr><th>Bathrooms</th>@foreach ($properties as $property)<td>{{ $property->bathrooms }}</td>@endforeach</tr>
        <tr><th>Property type</th>@foreach ($properties as $property)<td>{{ $property->category->name }}</td>@endforeach</tr>
        <tr><th>Features</th>@foreach ($properties as $property)<td>{{ $property->amenities->pluck('name')->join(' · ') ?: '—' }}</td>@endforeach</tr>
        <tr><th>Illustrative rental estimate</th>@foreach ($properties as $property)<td>@if ($rentalBenchmarks[$property->id])@money($rentalBenchmarks[$property->id] / 12, $property->currency) / month<br><span class="estimate-tag">Listing-derived estimate</span>@else<span class="estimate-tag">No rental listings in this demo destination</span>@endif</td>@endforeach</tr>
        <tr><th>Illustrative rental yield</th>@foreach ($properties as $property)<td>@if ($rentalBenchmarks[$property->id] && $property->price > 0){{ number_format(($rentalBenchmarks[$property->id] / $property->price) * 100, 2) }}% gross<br><span class="estimate-tag">Before expenses · indicative only</span>@else<span class="estimate-tag">Not available</span>@endif</td>@endforeach</tr>
    </tbody></table></div>
    <p class="disclaimer">Investment assumptions are illustrative estimates only and are not verified market data or financial advice.</p>
    <dialog class="compare-confirm-dialog" data-compare-dialog aria-labelledby="compare-confirm-title">
        <div class="compare-confirm-content">
            <span class="eyebrow">PLEASE CONFIRM</span>
            <h2 id="compare-confirm-title">Are you sure?</h2>
            <p data-compare-confirm-message></p>
            <div class="compare-confirm-actions">
                <button class="button button-quiet" type="button" data-compare-cancel>Cancel</button>
                <form method="POST" data-compare-confirm-form>@csrf @method('DELETE')<button class="button button-remove" type="submit">Remove</button></form>
            </div>
        </div>
    </dialog>
@else
    <div class="empty-state"><span class="empty-mark">⇄</span><span class="eyebrow">YOUR SHORTLIST, SIDE BY SIDE</span><h2>Nothing to compare <em>just yet.</em></h2><p>Explore the collection and add up to four homes to your comparison.</p><a class="button button-dark" href="{{ route('properties.index') }}">Find a home <span>↗</span></a></div>
@endif
</section>
@endsection
