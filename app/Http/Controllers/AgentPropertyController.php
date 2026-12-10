<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgentPropertyController extends Controller
{
    public function create(): View
    {
        return view('properties.form', [
            'property' => new Property,
            'locations' => Location::orderBy('city')->get(),
            'categories' => PropertyCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Property::class);
        $agent = $request->user()->agent;
        abort_unless($agent, 403, 'An agent profile is required.');

        $data = $this->validateProperty($request);
        $data['property_type'] = PropertyCategory::findOrFail($data['category_id'])->name;
        $data['status'] ??= 'available';
        $data['agent_id'] = $agent->id;
        $location = Location::findOrFail($data['location_id']);
        $data['latitude'] = $data['latitude'] ?? $location->latitude;
        $data['longitude'] = $data['longitude'] ?? $location->longitude;
        $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        $data['reference'] = 'EE-'.Str::upper(Str::random(6));
        $data['is_published'] = $data['status'] !== 'draft';
        $data['published_at'] = $data['is_published'] ? now() : null;
        $property = Property::create($data);
        $this->saveGallery($property, $request);
        $this->saveTour($property, $request);

        return redirect()->route('agent.dashboard')->with('success', 'Your property listing has been created.');
    }

    public function edit(Request $request, Property $property): View
    {
        Gate::authorize('update', $property);

        return view('properties.form', [
            'property' => $property,
            'locations' => Location::orderBy('city')->get(),
            'categories' => PropertyCategory::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);
        $data = $this->validateProperty($request, false);
        $data['cover_image'] = $data['cover_image'] ?? $property->cover_image;
        $location = Location::findOrFail($data['location_id']);
        $data['latitude'] = $data['latitude'] ?? $location->latitude;
        $data['longitude'] = $data['longitude'] ?? $location->longitude;
        if ($data['status'] !== 'draft' && ! $property->published_at) {
            $data['published_at'] = now();
        }
        $property->update($data);
        $this->saveGallery($property, $request);
        $this->saveTour($property, $request);

        return redirect()->route('agent.dashboard')->with('success', 'Your listing has been updated.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('delete', $property);
        $property->delete();

        return back()->with('success', 'Your listing has been archived.');
    }

    private function validateProperty(Request $request, bool $creating = true): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'tagline' => ['nullable', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:40', 'max:12000'],
            'location_id' => ['required', 'exists:locations,id'],
            'category_id' => ['required', 'exists:property_categories,id'],
            'property_type' => [$creating ? 'nullable' : 'required', 'string', 'max:60'],
            'purpose' => ['required', Rule::in(['buy', 'rent', 'investment'])],
            'status' => [$creating ? 'sometimes' : 'required', Rule::in(['available', 'pending', 'sold', 'rented', 'draft'])],
            'address' => ['nullable', 'string', 'max:180'],
            'price' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'currency' => ['required', 'string', 'size:3'],
            'bedrooms' => ['required', 'integer', 'min:0', 'max:30'],
            'bathrooms' => ['required', 'integer', 'min:0', 'max:30'],
            'interior_sqm' => ['required', 'integer', 'min:1'],
            'land_sqm' => ['nullable', 'integer', 'min:1'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'cover_image' => ['nullable', 'url', 'max:2048'],
            'images' => ['nullable', 'array', 'max:12'],
            'images.*' => ['image', 'max:8192'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'floor_plan_image' => ['nullable', 'url', 'max:2048'],
            'floor_plan_upload' => ['nullable', 'image', 'max:8192'],
            'scene_names' => ['nullable', 'array', 'max:12'],
            'scene_names.*' => ['nullable', 'string', 'max:120'],
            'scene_images' => ['nullable', 'array', 'max:12'],
            'scene_images.*' => ['nullable', 'image', 'max:16384'],
        ]);

        if ($creating && blank($data['cover_image'] ?? null) && ! $request->hasFile('images')) {
            $request->validate(['cover_image' => ['required', 'url']]);
        }

        return $data;
    }

    private function saveGallery(Property $property, Request $request): void
    {
        $storedPaths = [];
        foreach ($request->file('images', []) ?? [] as $position => $image) {
            $path = $image->store('properties', 'public');
            $storedPaths[] = $path;
            $property->images()->create([
                'path' => $path,
                'caption' => $property->title,
                'position' => $position,
            ]);
        }

        if ($storedPaths !== []) {
            $property->update(['cover_image' => $storedPaths[0]]);
        }
    }

    private function saveTour(Property $property, Request $request): void
    {
        $hasTour = $request->filled('external_url') || $request->filled('floor_plan_image')
            || $request->hasFile('floor_plan_upload') || $request->hasFile('scene_images');
        if (! $hasTour) return;

        $tour = $property->tour()->firstOrCreate(['property_id' => $property->id]);
        $floorPlan = $request->filled('floor_plan_image') ? $request->input('floor_plan_image') : $tour->floor_plan_image;
        if ($request->hasFile('floor_plan_upload')) {
            $floorPlan = $request->file('floor_plan_upload')->store('tours/floorplans', 'public');
        }
        $tour->update([
            'external_url' => $request->input('external_url'),
            'floor_plan_image' => $floorPlan,
            'is_published' => true,
        ]);

        foreach ($request->file('scene_images', []) as $position => $image) {
            $path = $image->store('tours/scenes', 'public');
            $tour->scenes()->create([
                'name' => $request->input("scene_names.$position", 'Room '.($position + 1)),
                'image' => $path,
                'position' => $position,
            ]);
        }
        if (! $tour->initial_scene) {
            $tour->update(['initial_scene' => (string) ($tour->scenes()->first()?->id)]);
        }
    }
}
