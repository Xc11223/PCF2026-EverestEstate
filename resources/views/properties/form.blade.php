@extends('layouts.app')
@section('title', $property->exists ? 'Edit residence — Élite Estates' : 'Create a listing — Élite Estates')
@section('content')
<section class="page-hero page-hero-short"><div><span class="eyebrow">ÉLITE ESTATES · ADVISOR STUDIO</span><h1>{{ $property->exists ? 'Edit' : 'Add' }} a <em>property.</em></h1><p>{{ $property->exists ? 'Update your listing details.' : 'Enter the essentials to publish a new listing.' }}</p></div></section>
<section class="section property-form-section"><form class="dashboard-panel property-form-grid" method="POST" action="{{ $property->exists ? route('agent.properties.update', $property) : route('agent.properties.store') }}" enctype="multipart/form-data">
    @csrf @if ($property->exists) @method('PUT') @endif
    <label class="field-label full-width">Property title<input name="title" value="{{ old('title', $property->title) }}" required maxlength="180" placeholder="The residence at..."></label>
    @if ($property->exists)<label class="field-label full-width">Tagline<input name="tagline" value="{{ old('tagline', $property->tagline) }}" maxlength="180" placeholder="A rare expression of place."></label>@endif
    <label class="field-label">Destination<select name="location_id" required>@foreach ($locations as $location)<option value="{{ $location->id }}" @selected((string) old('location_id', $property->location_id) === (string) $location->id)>{{ $location->city }}, {{ $location->country }}</option>@endforeach</select></label>
    <label class="field-label">Category<select name="category_id" required>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $property->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    @if ($property->exists)<label class="field-label">Property type<input name="property_type" value="{{ old('property_type', $property->property_type) }}" required placeholder="Villa, Penthouse..."></label>@endif
    <label class="field-label">Purpose<select name="purpose" required>@foreach (['buy' => 'For sale', 'rent' => 'For rent', 'investment' => 'Investment'] as $value => $label)<option value="{{ $value }}" @selected(old('purpose', $property->purpose ?: 'buy') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="field-label">Asking price<input name="price" type="number" min="1" step="1" value="{{ old('price', $property->price) }}" required></label>
    <label class="field-label">Currency<select name="currency" required>@foreach (config('currencies.usd_rates') as $currency => $rate)<option value="{{ $currency }}" @selected(old('currency', $property->currency ?: 'USD') === $currency)>{{ $currency }} · {{ config('currencies.options.'.$currency) }}</option>@endforeach</select></label>
    <label class="field-label">Bedrooms<input name="bedrooms" type="number" min="0" max="30" value="{{ old('bedrooms', $property->bedrooms ?? 0) }}" required></label>
    <label class="field-label">Bathrooms<input name="bathrooms" type="number" min="0" max="30" value="{{ old('bathrooms', $property->bathrooms ?? 0) }}" required></label>
    <label class="field-label">Interior area · m²<input name="interior_sqm" type="number" min="1" value="{{ old('interior_sqm', $property->interior_sqm) }}" required></label>
    @if ($property->exists)
        <label class="field-label">Land area · m²<input name="land_sqm" type="number" min="1" value="{{ old('land_sqm', $property->land_sqm) }}"></label>
        <label class="field-label">Availability<select name="status" required>@foreach (['available' => 'Available', 'pending' => 'Pending', 'sold' => 'Sold', 'rented' => 'Rented', 'draft' => 'Draft'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $property->status ?: 'available') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="field-label">Neighbourhood / address<input name="address" value="{{ old('address', $property->address) }}" maxlength="180" placeholder="The neighbourhood"></label>
        <label class="field-label">Approx. latitude <span>Optional · map display</span><input name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $property->latitude) }}"></label>
        <label class="field-label">Approx. longitude <span>Optional · map display</span><input name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $property->longitude) }}"></label>
    @else
        <details class="property-optional full-width">
            <summary>Optional details</summary>
            <div class="property-form-grid property-form-nested">
                <label class="field-label full-width">Tagline<input name="tagline" value="{{ old('tagline') }}" maxlength="180" placeholder="A rare expression of place."></label>
                <label class="field-label">Land area · m²<input name="land_sqm" type="number" min="1" value="{{ old('land_sqm') }}"></label>
                <label class="field-label">Neighbourhood / address<input name="address" value="{{ old('address') }}" maxlength="180" placeholder="The neighbourhood"></label>
                <label class="field-label">Approx. latitude<input name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude') }}"></label>
                <label class="field-label">Approx. longitude<input name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude') }}"></label>
            </div>
        </details>
    @endif
    @php($cover = $property->cover_image && \Illuminate\Support\Str::startsWith($property->cover_image, ['http://','https://']) ? $property->cover_image : '')
    <label class="field-label full-width">Property photo<input name="cover_image" type="url" value="{{ old('cover_image', $cover) }}" placeholder="Paste an image URL or upload below"></label>
    <label class="field-label full-width">Or upload photos<input class="file-input" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple><span>Up to 12 images · JPEG, PNG or WebP · 8 MB each</span></label>
    @if ($property->exists && $property->images->isNotEmpty())<div class="full-width"><span class="eyebrow">CURRENT GALLERY</span><div class="dashboard-property-grid">@foreach ($property->images as $image)<img class="gallery-preview" src="{{ \Illuminate\Support\Str::startsWith($image->path, ['http://','https://']) ? $image->path : \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $image->caption ?? $property->title }}">@endforeach</div></div>@endif
    <details class="property-optional full-width">
        <summary>360° virtual tour</summary>
        <div class="property-form-grid property-form-nested">
            <label class="field-label full-width">External virtual tour URL<input name="external_url" type="url" value="{{ old('external_url', $property->tour?->external_url) }}" placeholder="https://matterport.com/..."></label>
            <label class="field-label full-width">Floor plan image URL<input name="floor_plan_image" type="url" value="{{ old('floor_plan_image', $property->tour?->floor_plan_image && str_starts_with($property->tour->floor_plan_image, 'http') ? $property->tour->floor_plan_image : '') }}" placeholder="https://.../floor-plan.jpg"></label>
            <label class="field-label full-width">Or upload a floor plan<input class="file-input" name="floor_plan_upload" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <label class="field-label">First room name<input name="scene_names[]" maxlength="120" value="{{ $property->tour?->scenes->first()?->name }}" placeholder="Living room"></label>
            <label class="field-label">Add panoramic image<input class="file-input" name="scene_images[]" type="file" accept="image/jpeg,image/png,image/webp"></label>
            <label class="field-label">Second room name<input name="scene_names[]" maxlength="120" placeholder="Bedroom"></label>
            <label class="field-label">Add panoramic image<input class="file-input" name="scene_images[]" type="file" accept="image/jpeg,image/png,image/webp"></label>
        </div>
    </details>
    <label class="field-label full-width">Description<textarea name="description" rows="5" required minlength="40" maxlength="12000" placeholder="Briefly describe the property.">{{ old('description', $property->description) }}</textarea></label>
    <p class="property-form-note full-width">{{ $property->exists ? 'Only your own listings can be edited.' : 'New properties are published as available and appear first in newest listings.' }}</p>
    <button class="button button-gold" type="submit">{{ $property->exists ? 'Save changes' : 'Add property' }} <span>↗</span></button>
</form></section>
@endsection
