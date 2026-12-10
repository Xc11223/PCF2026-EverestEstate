<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PropertyTourController extends Controller
{
    public function update(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('update', $property);
        $data = $request->validate([
            'external_url' => ['nullable', 'url', 'max:2048'],
            'floor_plan_image' => ['nullable', 'url', 'max:2048'],
            'floor_plan_upload' => ['nullable', 'image', 'max:8192'],
            'scene_names' => ['nullable', 'array', 'max:12'],
            'scene_names.*' => ['nullable', 'string', 'max:120'],
            'scene_images' => ['nullable', 'array', 'max:12'],
            'scene_images.*' => ['nullable', 'image', 'max:16384'],
        ]);

        $tour = $property->tour()->firstOrCreate(['property_id' => $property->id]);
        $floorPlan = $data['floor_plan_image'] ?? $tour->floor_plan_image;
        if ($request->hasFile('floor_plan_upload')) {
            $floorPlan = $request->file('floor_plan_upload')->store('tours/floorplans', 'public');
        }
        $tour->update([
            'external_url' => $data['external_url'] ?? null,
            'floor_plan_image' => $floorPlan,
            'is_published' => true,
        ]);

        foreach ($request->file('scene_images', []) as $position => $image) {
            $path = $image->store('tours/scenes', 'public');
            $tour->scenes()->create([
                'name' => $data['scene_names'][$position] ?? 'Room '.($position + 1),
                'image' => $path,
                'position' => $position,
            ]);
        }

        if ($tour->scenes()->exists() && ! $tour->initial_scene) {
            $tour->update(['initial_scene' => (string) $tour->scenes()->first()->id]);
        }

        return back()->with('success', 'Virtual tour updated.');
    }

    public function destroyScene(Request $request, Property $property, int $scene): RedirectResponse
    {
        Gate::authorize('update', $property);
        $sceneModel = $property->tour?->scenes()->whereKey($scene)->firstOrFail();
        if (! str_starts_with($sceneModel->image, 'http')) {
            Storage::disk('public')->delete($sceneModel->image);
        }
        $sceneModel->delete();
        return back()->with('success', 'Tour scene removed.');
    }
}
