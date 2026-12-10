@extends('layouts.app')
@section('title', 'My estate — Élite Estates')
@section('content')
<section class="dashboard-shell">
    <div class="dashboard-hero"><div class="dashboard-hero-inner"><div><span class="eyebrow">YOUR PRIVATE ÉLITE ACCOUNT</span><h1>Welcome back, <em>{{ Str::before($user->name, ' ') }}.</em></h1><p>Your collection, thoughtfully brought together.</p></div><a class="button button-outline" href="{{ route('properties.index') }}">Discover a new address <span>↗</span></a></div></div>
    <nav class="dashboard-nav"><a class="is-active" href="{{ route('client.dashboard') }}">Overview</a><a href="#saved-homes">Saved homes</a><a href="#appointments">Viewings</a><a href="#portfolio">Investment portfolio</a><a href="{{ route('properties.compare') }}">Compare homes</a><a href="#saved-deals">Private deals</a><a href="{{ route('account.settings') }}">Settings</a></nav>
    <div class="dashboard-content">
        <div class="stat-grid">
            <div class="stat-card"><span>Saved residences</span><strong>{{ $user->favoriteProperties()->count() }}</strong><small>In your private collection</small></div>
            <div class="stat-card"><span>Viewings requested</span><strong>{{ $user->viewingRequests()->count() }}</strong><small>Across your shortlist</small></div>
            <div class="stat-card"><span>Homes to compare</span><strong>{{ $user->comparedProperties()->count() }}</strong><small>Up to four at a time</small></div>
            <div class="stat-card"><span>Saved opportunities</span><strong>{{ $user->savedDeals()->count() }}</strong><small>Private deal collection</small></div>
        </div>
        <section class="dashboard-block" id="saved-homes"><div class="dashboard-block-heading"><div><span class="eyebrow">YOUR PRIVATE COLLECTION</span><h2>Saved residences.</h2></div><a class="text-link" href="{{ route('properties.index') }}">Discover more ↗</a></div>
            @if ($favorites->isNotEmpty())<div class="dashboard-property-grid">@foreach ($favorites as $property)@include('components.property-card', ['property' => $property])@endforeach</div>@else<div class="dashboard-empty">The right one is out there. <a href="{{ route('properties.index') }}">Explore the collection ↗</a></div>@endif
        </section>
        <section class="dashboard-block" id="appointments"><div class="dashboard-block-heading"><div><span class="eyebrow">TIME WELL SPENT</span><h2>Private viewings.</h2></div></div>
            <div class="dashboard-panel dashboard-table-wrap">@if ($viewings->isNotEmpty())<table class="dashboard-table"><thead><tr><th>Residence</th><th>Requested for</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($viewings as $viewing)<tr><td><strong>{{ $viewing->property->title }}</strong><br><span>{{ $viewing->property->location->city }}</span></td><td>{{ $viewing->requested_for?->format('M j, Y · g:i A') ?? 'Time to be arranged' }}</td><td><span class="status-pill status-{{ $viewing->status }}">{{ $viewing->status }}</span></td><td>@if ($viewing->status === 'pending')<form method="POST" action="{{ route('viewings.destroy', $viewing) }}" onsubmit="return confirm('Cancel this viewing request?')">@csrf @method('DELETE')<button class="text-link" type="submit">Cancel request</button></form>@endif</td></tr>@endforeach</tbody></table>@else<div class="dashboard-empty">No viewings yet. <a href="{{ route('properties.index') }}">Find a home worth seeing ↗</a></div>@endif</div>
        </section>
        <section class="dashboard-block" id="portfolio"><div class="dashboard-block-heading"><div><span class="eyebrow">ESTATIQ · ILLUSTRATIVE ONLY</span><h2>Your investment portfolio.</h2></div><a class="text-link" href="{{ route('properties.index', ['purpose' => 'investment']) }}">Explore opportunities ↗</a></div>
            @if ($portfolio && $portfolio->properties->isNotEmpty())
                @php($currencyFormatter = app(\App\Support\CurrencyFormatter::class))
                @foreach ($portfolio->properties->groupBy(fn($home) => $currencyFormatter->displayCurrency($home->pivot->currency)) as $currency => $homes)
                    @php($convertValue = fn($home, $key) => $currencyFormatter->convert($home->pivot->{$key}, $home->pivot->currency, $currency))
                    @php($purchaseTotal = $homes->sum(fn($home) => $convertValue($home, 'purchase_price')))
                    @php($valueTotal = $homes->sum(fn($home) => $convertValue($home, 'current_value')))
                    @php($annualRent = $homes->sum(fn($home) => $convertValue($home, 'monthly_rent') * 12))
                    @php($annualCosts = $homes->sum(fn($home) => $convertValue($home, 'annual_expenses')))
                    @php($chartData = ['labels' => $homes->pluck('title')->values(), 'purchase' => $homes->map(fn($home) => $convertValue($home, 'purchase_price'))->values(), 'current' => $homes->map(fn($home) => $convertValue($home, 'current_value'))->values()])
                    <div class="portfolio-currency-block"><span class="eyebrow">{{ $currency }} · ILLUSTRATIVE ESTIMATES</span><div class="dashboard-two-col"><div class="dashboard-panel"><div class="stat-grid"><div class="stat-card"><span>Estimated value · {{ $currency }}</span><strong>{{ number_format($valueTotal / 1000000, 2) }}m</strong><small>Your current-value inputs, not verified market data</small></div><div class="stat-card"><span>Value change</span><strong>{{ $purchaseTotal > 0 ? number_format(($valueTotal - $purchaseTotal) / $purchaseTotal * 100, 1) : '0.0' }}%</strong><small>Current value vs. your purchase-price inputs</small></div></div><div class="portfolio-chart-wrap"><canvas data-portfolio-chart data-chart="{{ json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" aria-label="Purchase and current estimated value by residence in {{ $currency }}"></canvas></div><p class="disclaimer">Side-by-side inputs only. No historical performance or future growth is implied.</p></div>
                        <div class="dashboard-panel"><span class="eyebrow">ANNUAL RENTAL SNAPSHOT · {{ $currency }}</span><h3>{{ number_format($annualRent - $annualCosts) }}</h3><p class="disclaimer">Estimated annual income after your stated expenses.</p><div class="dashboard-list">@foreach ($homes as $home)@php($homeValue = $convertValue($home, 'current_value'))@php($homeProfit = $convertValue($home, 'monthly_rent') * 12 - $convertValue($home, 'annual_expenses'))<div class="dashboard-list-item"><img src="{{ \Illuminate\Support\Str::startsWith($home->cover_image, ['http://','https://']) ? $home->cover_image : \Illuminate\Support\Facades\Storage::url($home->cover_image) }}" alt="{{ $home->title }}"><div><strong>{{ $home->title }}</strong><small>Est. yield: {{ $homeValue > 0 ? number_format(($homeProfit / $homeValue) * 100, 2) : '0.00' }}%</small></div><form method="POST" action="{{ route('portfolio.properties.destroy', $home) }}">@csrf @method('DELETE')<button class="text-link" type="submit" aria-label="Remove {{ $home->title }}">×</button></form></div>@endforeach</div></div></div></div>
                @endforeach
            @else<div class="dashboard-panel dashboard-empty">Your portfolio begins with a possibility. Add any residence from its details page to see an illustrative overview.</div>@endif
        </section>
        <section class="dashboard-block" id="saved-deals"><div class="dashboard-block-heading"><div><span class="eyebrow">A MOMENT WORTH NOTICING</span><h2>Saved opportunities.</h2></div><a class="text-link" href="{{ route('deals.index') }}">View all deals ↗</a></div>
            @if ($savedDeals->isNotEmpty())<div class="deal-grid">@foreach ($savedDeals as $deal)@include('components.deal-card', ['deal' => $deal])@endforeach</div>@else<div class="dashboard-empty">Your private deal list is ready when you are. <a href="{{ route('deals.index') }}">Explore opportunities ↗</a></div>@endif
        </section>
        <section class="dashboard-block"><div class="dashboard-block-heading"><div><span class="eyebrow">A CONTINUING SEARCH</span><h2>Recently viewed.</h2></div></div>
            @if ($recent->isNotEmpty())<div class="dashboard-property-grid">@foreach ($recent as $property)@include('components.property-card', ['property' => $property])@endforeach</div>@else<div class="dashboard-empty">The homes you view will appear here, ready when you are.</div>@endif
        </section>
    </div>
</section>
@endsection
