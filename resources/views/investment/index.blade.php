@extends('layouts.app')
@section('title', 'Estatiq investment intelligence — Élite Estates')
@section('content')
@php($currencyFormatter = app(\App\Support\CurrencyFormatter::class))
@php($calculatorCurrency = $currencyFormatter->displayCurrency('USD'))
<section class="page-hero page-hero-investment"><div><span class="eyebrow">ESTATIQ · A MORE INFORMED PERSPECTIVE</span><h1>Look closer.<br><em>Think further.</em></h1><p>Clear, illustrative tools for the questions that matter.<br>Grounded in the Élite collection—not a substitute for advice.</p></div></section>
<section class="investment-intro"><span class="eyebrow">THE ÉLITE COLLECTION · LIVE LISTING DATA</span><p>These location snapshots are calculated from our current demonstration listings. They are illustrative, may reflect very small sample sizes, and are not independently verified market information.</p></section>
<section class="section insight-section"><div class="section-heading"><div><span class="eyebrow">A VIEW ACROSS SIX DESTINATIONS</span><h2>Places, in <em>perspective.</em></h2></div><span class="sample-note">{{ $availableCount }} available collection listings · current demo dataset</span></div>
    <div class="stat-grid insight-stats"><div class="stat-card"><span>Available residences</span><strong>{{ $availableCount }}</strong><small>Current sample listings</small></div><div class="stat-card"><span>For sale</span><strong>{{ $saleCount }}</strong><small>Across six destinations</small></div><div class="stat-card"><span>For rent</span><strong>{{ $rentCount }}</strong><small>Annual asking rent, where listed</small></div><div class="stat-card"><span>Destinations</span><strong>{{ $destinations->count() }}</strong><small>International collection</small></div></div>
    @php($marketChart = ['labels' => $destinations->map(fn($item) => $item['location']->city)->values(), 'values' => $destinations->map(fn($item) => $item['listing_count'])->values()])
    <div class="insight-chart-panel"><span class="eyebrow">AVAILABLE SALE LISTINGS · LIVE DEMO DATA</span><div class="insight-chart-wrap"><canvas data-market-count-chart data-chart="{{ json_encode($marketChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}" aria-label="Available sale listings by destination"></canvas></div></div>
    <div class="insight-table-wrap"><table class="insight-table"><thead><tr><th>DESTINATION</th><th>SALE LISTINGS</th><th>AVG. ASKING PRICE</th><th>AVG. PRICE / M²</th><th>LISTED ANNUAL RENT</th><th>SAMPLE INDICATOR</th></tr></thead><tbody>
        @foreach ($destinations as $item)
            @php($maxCount = max(1, $destinations->max('listing_count')))
            <tr><td><strong>{{ $item['location']->city }}</strong><small>{{ $item['location']->country }}</small></td><td>{{ $item['listing_count'] }}</td><td>@if($item['average_price'])@money($item['average_price'], $item['currency'])@else — @endif</td><td>@if($item['price_per_sqm'])@money($item['price_per_sqm'], $item['currency']) / m² @else — @endif</td><td>@if($item['annual_rent'])@money($item['annual_rent'], $item['currency']) / year <small>({{ $item['rental_count'] }} rental listing)</small>@else No rental listing @endif</td><td><span class="sample-bar"><i style="width:{{ max(5, $item['listing_count'] / $maxCount * 100) }}%"></i></span></td></tr>
        @endforeach
    </tbody></table></div>
</section>
<section class="section calculator-hub"><div class="section-heading"><div><span class="eyebrow">YOUR ASSUMPTIONS · YOUR DECISION</span><h2>Run the <em>numbers.</em></h2></div><p>Change any input to explore an estimate.<br>Nothing is stored or shared.</p></div>
    <div class="investment-calculators">
        <section class="investment-calc-card"><div class="calc-card-heading"><span class="calc-number">01</span><div><span class="eyebrow">ESTATIQ · RENTAL SCENARIO</span><h3>Return on investment.</h3></div></div>
            <div class="investment-input-grid">
                <label class="field-label">Property purchase price · {{ $calculatorCurrency }}<input type="number" min="0" step="1000" value="{{ (int) $currencyFormatter->convert(1000000, 'USD') }}" data-investment-price></label>
                <label class="field-label">Initial investment · {{ $calculatorCurrency }}<input type="number" min="0" step="1000" value="{{ (int) $currencyFormatter->convert(250000, 'USD') }}" data-investment-capital></label>
                <label class="field-label">Monthly rental income · {{ $calculatorCurrency }}<input type="number" min="0" step="100" value="{{ (int) $currencyFormatter->convert(6000, 'USD') }}" data-investment-rent></label>
                <label class="field-label">Annual operating expenses · {{ $calculatorCurrency }}<input type="number" min="0" step="100" value="{{ (int) $currencyFormatter->convert(12000, 'USD') }}" data-investment-expenses></label>
                <label class="field-label">Additional costs · {{ $calculatorCurrency }}<input type="number" min="0" step="100" value="{{ (int) $currencyFormatter->convert(25000, 'USD') }}" data-investment-costs></label>
            </div>
            <div class="investment-results">
                <div><span>Annual rental income</span><strong data-roi-gross>—</strong></div><div><span>Annual operating expenses</span><strong data-roi-cost-total>—</strong></div><div><span>Estimated annual profit</span><strong data-roi-profit>—</strong></div><div><span>Gross rental yield</span><strong data-roi-gross-yield>—</strong></div><div><span>Net rental yield</span><strong data-roi-net-yield>—</strong></div><div><span>Estimated ROI</span><strong data-roi-return>—</strong></div>
            </div><p class="calc-disclaimer">Illustrative only. Excludes tax, vacancy, financing, transaction costs and local variations. Not financial advice.</p>
        </section>
        <section class="investment-calc-card"><div class="calc-card-heading"><span class="calc-number">02</span><div><span class="eyebrow">ESTATIQ · FINANCING SCENARIO</span><h3>Mortgage estimate.</h3></div></div>
            <div class="investment-input-grid"><label class="field-label">Property price · {{ $calculatorCurrency }}<input type="number" min="0" step="1000" value="{{ (int) $currencyFormatter->convert(1000000, 'USD') }}" data-mortgage-hub-price></label><label class="field-label">Down payment · {{ $calculatorCurrency }}<input type="number" min="0" step="1000" value="{{ (int) $currencyFormatter->convert(200000, 'USD') }}" data-mortgage-down></label><label class="field-label">Annual interest rate · %<input type="number" min="0" max="30" step=".1" value="4.5" data-mortgage-hub-rate></label><label class="field-label">Loan term · years<input type="number" min="1" max="40" value="25" data-mortgage-hub-years></label></div>
            <div class="mortgage-summary"><span>ILLUSTRATIVE MONTHLY PAYMENT</span><strong data-mortgage-hub-payment>—</strong></div>
            <div class="investment-results investment-results-three"><div><span>Loan amount</span><strong data-mortgage-loan>—</strong></div><div><span>Total interest</span><strong data-mortgage-interest>—</strong></div><div><span>Total repayment</span><strong data-mortgage-total>—</strong></div></div><p class="calc-disclaimer">A principal-and-interest estimate only. Actual rates and eligibility depend on your lender and circumstances.</p>
        </section>
    </div>
</section>
<section class="investment-bottom"><div><span class="eyebrow">THINKING OF MAKING A MOVE?</span><h2>Start with the <em>right home.</em></h2></div><a class="button button-gold" href="{{ route('properties.index', ['purpose' => 'investment']) }}">Explore the collection <span>↗</span></a></section>
@endsection
