@extends('layouts.app')
@section('title', 'Residence not found — Élite Estates')
@section('content')
<section class="error-page"><span class="error-code">404</span><span class="eyebrow">NOT EVERY ADDRESS IS EASY TO FIND</span><h1>This page has <em>moved on.</em></h1><p>The page you’re looking for may have been updated, or the residence has left our collection.</p><a class="button button-gold" href="{{ route('home') }}">Return to Élite Estates <span>↗</span></a></section>
@endsection
