@extends('layouts.app')
@section('title', 'Private opportunities — Élite Estates')
@section('content')
<section class="page-hero page-hero-deals"><div><span class="eyebrow">SELECTED FOR THEIR DISTINCTIVE VALUE</span><h1>Worth a closer <em>look.</em></h1><p>Private opportunities, price adjustments and considered investments.<br>Available for a limited time.</p></div></section>
<section class="section deals-page-section">
    <div class="deals-intro"><span class="eyebrow">THE OPPORTUNITY EDIT</span><p>Every opportunity is personally reviewed by our local advisors. Investment assumptions are illustrative and are not verified market forecasts.</p></div>
    @if ($deals->isNotEmpty())<div class="deal-grid deal-grid-page">@foreach ($deals as $deal) @include('components.deal-card', ['deal' => $deal]) @endforeach</div><div class="pagination-wrap">{{ $deals->links() }}</div>
    @else<div class="empty-state"><span class="empty-mark">É</span><span class="eyebrow">GOOD THINGS TAKE TIME</span><h2>New opportunities <em>are on their way.</em></h2><p>Our advisors are always looking for the right opportunity. Check back soon.</p><a href="{{ route('properties.index') }}" class="button button-outline">Explore all homes ↗</a></div>@endif
</section>
<section class="disclaimer-band"><span class="eyebrow">A NOTE ON INVESTMENT</span><p>All price and rental estimates on this site are illustrative, based on sample assumptions, and are not financial advice or a guarantee of future performance. Please speak with an independent advisor before making an investment decision.</p></section>
@endsection
