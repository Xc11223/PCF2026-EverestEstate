@extends('layouts.app')
@section('title', 'Arché journal — Élite Estates')
@section('content')
<section class="architecture-hero"><div class="architecture-hero-image"></div><div class="architecture-hero-copy"><span class="eyebrow">ARCHÉ · THE BUILT WORLD, BEAUTIFULLY TOLD</span><h1>Where architecture<br>becomes <em>feeling.</em></h1><p>Stories of light, material and the places<br>that stay with us.</p></div><span class="architecture-caption">A PRIVATE ÉLITE ESTATES JOURNAL · ISSUE 01</span></section>
<section class="section architecture-section"><div class="journal-intro"><span class="eyebrow">THE JOURNAL</span><p>We believe a home is more than what can be measured. It is the considered line of an architect, the welcome quiet of a room, the way a place makes you feel before you have found the words.</p></div>
    @forelse ($stories as $story)
        @php($storyImage = \Illuminate\Support\Str::startsWith($story->cover_image, ['http://', 'https://']) ? $story->cover_image : \Illuminate\Support\Facades\Storage::url($story->cover_image))
        <article class="editorial-story reveal @if($loop->iteration % 2 === 0) editorial-reverse @endif">
            <a class="editorial-image" @if($story->property) href="{{ route('properties.show', $story->property) }}" @else href="{{ route('properties.index') }}" @endif><img src="{{ $storyImage }}" alt="{{ $story->title }}" loading="lazy"><span>0{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></a>
            <div class="editorial-copy"><span class="eyebrow">{{ $story->eyebrow ?? 'ARCHÉ · THE JOURNAL' }}</span><h2>{{ $story->title }}</h2><p>{{ $story->excerpt }}</p><div class="editorial-credit"><span>IN CONVERSATION WITH</span><strong>{{ $story->architect ?? 'The Élite Estates journal' }}</strong></div>@if($story->property)<a class="text-link" href="{{ route('properties.show', $story->property) }}">Discover the residence <span>↗</span></a>@endif</div>
        </article>
    @empty
        <div class="empty-state"><span class="eyebrow">THE JOURNAL IS TAKING SHAPE</span><h2>Stories coming <em>soon.</em></h2><a class="button button-outline" href="{{ route('properties.index') }}">Explore our residences ↗</a></div>
    @endforelse
    <div class="pagination-wrap">{{ $stories->links() }}</div>
</section>
<section class="journal-note"><span class="eyebrow">A HOME IS A STORY, STILL BEING WRITTEN.</span></section>
@endsection
