<?php

namespace App\Http\Controllers;

use App\Models\ArchitecturalStory;
use App\Models\Deal;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminManagementController extends Controller
{
    public function updateProperty(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(
                $property->status === 'tour_showcase'
                    ? ['tour_showcase', 'draft']
                    : ['available', 'pending', 'sold', 'rented', 'draft', 'tour_showcase'],
            )],
            'is_featured' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
        ]);
        $property->update($data);

        return back()->with('success', 'Listing status and visibility updated.');
    }

    public function updatePremiumFeatures(Request $request, Property $property): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'floor_plan_image' => ['nullable', 'url', 'max:2048'],
        ]);
        $property->update([
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ]);
        if ($request->filled('external_url') || $request->filled('floor_plan_image')) {
            $property->tour()->updateOrCreate(
                ['property_id' => $property->id],
                [
                    'external_url' => $data['external_url'] ?? null,
                    'floor_plan_image' => $data['floor_plan_image'] ?? null,
                    'is_published' => true,
                ],
            );
        }
        return back()->with('success', 'Map and virtual tour settings updated.');
    }

    public function deleteProperty(Property $property): RedirectResponse
    {
        $property->delete();

        return back()->with('success', 'Property listing archived.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'You cannot change your own administrator access.');
        $data = $request->validate(['role' => ['required', 'in:admin,agent,client']]);
        $user->update(['role_id' => Role::where('name', $data['role'])->value('id')]);
        if ($data['role'] === 'agent') {
            $user->agent()->firstOrCreate([], ['title' => 'Élite Property Advisor']);
        }

        return back()->with('success', 'Account access has been updated.');
    }

    public function storeDeal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id', 'unique:deals,property_id'],
            'original_price' => ['required', 'numeric', 'min:1'],
            'asking_price' => ['required', 'numeric', 'min:1', 'lte:original_price'],
            'deal_type' => ['required', 'in:price_reduction,investment_opportunity,limited_time'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'description' => ['nullable', 'string', 'max:1500'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
        $deal = Deal::create([...$data, 'is_featured' => $request->boolean('is_featured'), 'is_published' => true]);
        $deal->property()->update(['price' => $data['asking_price']]);

        return back()->with('success', 'The private opportunity is now published.');
    }

    public function updateDeal(Request $request, Deal $deal): RedirectResponse
    {
        $data = $request->validate([
            'original_price' => ['required', 'numeric', 'min:1'],
            'asking_price' => ['required', 'numeric', 'min:1', 'lte:original_price'],
            'deal_type' => ['required', 'in:price_reduction,investment_opportunity,limited_time'],
            'expires_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:1500'],
            'is_featured' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
        ]);
        $deal->update($data);
        $deal->property()->update(['price' => $data['asking_price']]);

        return back()->with('success', 'Private opportunity updated.');
    }

    public function deleteDeal(Deal $deal): RedirectResponse
    {
        $deal->delete();

        return back()->with('success', 'Private opportunity removed.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:property_categories,name'],
        ]);
        PropertyCategory::create(['name' => $data['name'], 'slug' => Str::slug($data['name'])]);

        return back()->with('success', 'Property category added.');
    }

    public function deleteCategory(PropertyCategory $category): RedirectResponse
    {
        if ($category->properties()->withTrashed()->exists()) {
            return back()->with('error', 'Move the properties using this category before removing it.');
        }
        $category->delete();

        return back()->with('success', 'Property category removed.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'url', 'max:2048'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        if (Location::where('slug', Str::slug($data['city'].'-'.$data['country']))->exists()) {
            return back()->withErrors(['city' => 'That destination already exists.'])->withInput();
        }
        Location::create([
            ...$data,
            'slug' => Str::slug($data['city'].'-'.$data['country']),
        ]);

        return back()->with('success', 'Destination added to the collection.');
    }

    public function deleteLocation(Location $location): RedirectResponse
    {
        if ($location->properties()->withTrashed()->exists()) {
            return back()->with('error', 'Move the properties in this destination before removing it.');
        }
        $location->delete();

        return back()->with('success', 'Destination removed.');
    }

    public function updateCategory(Request $request, PropertyCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('property_categories')->ignore($category->id)],
        ]);
        $category->update(['name' => $data['name'], 'slug' => Str::slug($data['name'])]);

        return back()->with('success', 'Property category updated.');
    }

    public function updateLocation(Request $request, Location $location): RedirectResponse
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'image' => ['nullable', 'url', 'max:2048'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        if (Location::where('slug', Str::slug($data['city'].'-'.$data['country']))
            ->where('id', '!=', $location->id)->exists()) {
            return back()->withErrors(['city' => 'That destination already exists.'])->withInput();
        }
        $location->update([...$data, 'slug' => Str::slug($data['city'].'-'.$data['country'])]);

        return back()->with('success', 'Destination updated.');
    }

    public function storeStory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:12000'],
            'cover_image' => ['required', 'url', 'max:2048'],
            'architect' => ['nullable', 'string', 'max:120'],
        ]);
        ArchitecturalStory::create([
            ...$data,
            'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(5)),
            'is_published' => true,
        ]);

        return back()->with('success', 'Architectural story published.');
    }

    public function updateStory(Request $request, ArchitecturalStory $story): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'architect' => ['nullable', 'string', 'max:120'],
        ]);
        $story->update([...$data, 'slug' => Str::slug($data['title']).'-'.$story->id]);

        return back()->with('success', 'Architectural story updated.');
    }

    public function deleteStory(ArchitecturalStory $story): RedirectResponse
    {
        $story->delete();

        return back()->with('success', 'Architectural story removed.');
    }
}
