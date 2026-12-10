@extends('layouts.app')
@section('title', 'Private access — Élite Estates')
@section('content')
<section class="error-page"><span class="error-code">403</span><span class="eyebrow">A PRIVATE SPACE, RESERVED FOR ITS OWNER</span><h1>This door is <em>not yours to open.</em></h1><p>You don’t have permission to view this page or manage this listing.</p><a class="button button-outline" href="{{ route('home') }}">Back to the collection <span>↗</span></a></section>
@endsection
