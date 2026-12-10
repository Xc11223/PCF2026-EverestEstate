<?php

namespace App\Http\Controllers;

use App\Models\ArchitecturalStory;
use App\Models\Deal;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\User;
use App\Support\CurrencyFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function home(): View
    {
        return view('home', [
            'featured' => Property::published()->with(['location', 'category', 'agent.user'])
                ->where('is_featured', true)->latest('published_at')->take(6)->get(),
            'recent' => Property::published()->with(['location', 'category'])
                ->latest('published_at')->take(4)->get(),
            'deals' => Deal::query()->with('property.location')->where('is_published', true)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->whereHas('property', fn ($query) => $query->published())
                ->orderByDesc('is_featured')->latest()->take(3)->get(),
            'locations' => Location::query()->withCount(['properties' => fn ($query) => $query->published()])
                ->orderByDesc('properties_count')->take(6)->get(),
            'stories' => ArchitecturalStory::query()->where('is_published', true)->latest()->take(3)->get(),
            'agents' => User::query()->whereHas('role', fn ($query) => $query->where('name', 'agent'))
                ->with('agent')->take(4)->get(),
            'categories' => PropertyCategory::orderBy('name')->get(),
        ]);
    }

    public function properties(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'purpose' => ['nullable', 'in:buy,rent,investment'],
            'type' => ['nullable', 'string', 'max:60'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'min_size' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,size_desc'],
        ]);

        $currencyFormatter = app(CurrencyFormatter::class);
        $preferredCurrency = $currencyFormatter->preferredCurrency();
        $currencyPriceSql = 'properties.price';
        $currencyBindings = [];
        if ($preferredCurrency !== 'LOCAL') {
            [$currencyPriceSql, $currencyBindings] = $currencyFormatter->sqlPriceExpression('properties.price', $preferredCurrency);
        }

        $query = Property::published()->with(['location', 'category', 'agent.user']);
        $query->when($filters['q'] ?? null, function ($query, $term) {
            $query->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('location', fn ($location) => $location
                        ->where('city', 'like', "%{$term}%")
                        ->orWhere('country', 'like', "%{$term}%"));
            });
        });
        $query->when($filters['purpose'] ?? null, fn ($query, $purpose) => $query
            ->where('status', '!=', 'tour_showcase')
            ->where('purpose', $purpose));
        $query->when($filters['type'] ?? null, fn ($query, $type) => $query->where('property_type', $type));
        if (isset($filters['min_price'])) {
            $query->where('status', '!=', 'tour_showcase')
                ->whereRaw("{$currencyPriceSql} >= CAST(? AS DECIMAL(20, 2))", [...$currencyBindings, $filters['min_price']]);
        }
        if (isset($filters['max_price'])) {
            $query->where('status', '!=', 'tour_showcase')
                ->whereRaw("{$currencyPriceSql} <= CAST(? AS DECIMAL(20, 2))", [...$currencyBindings, $filters['max_price']]);
        }
        $query->when($filters['bedrooms'] ?? null, fn ($query, $count) => $query
            ->where('status', '!=', 'tour_showcase')
            ->where('bedrooms', '>=', $count));
        $query->when($filters['bathrooms'] ?? null, fn ($query, $count) => $query
            ->where('status', '!=', 'tour_showcase')
            ->where('bathrooms', '>=', $count));
        $query->when($filters['min_size'] ?? null, fn ($query, $size) => $query
            ->where('status', '!=', 'tour_showcase')
            ->where('interior_sqm', '>=', $size));

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderByRaw("CASE WHEN properties.status = ? THEN 1 ELSE 0 END", ['tour_showcase'])
                ->orderByRaw("{$currencyPriceSql} asc", $currencyBindings),
            'price_desc' => $query->orderByRaw("CASE WHEN properties.status = ? THEN 1 ELSE 0 END", ['tour_showcase'])
                ->orderByRaw("{$currencyPriceSql} desc", $currencyBindings),
            'size_desc' => $query->orderByRaw("CASE WHEN properties.status = ? THEN 1 ELSE 0 END", ['tour_showcase'])
                ->orderByDesc('interior_sqm'),
            default => $query->latest('published_at'),
        };

        $mapListings = (clone $query)->where('status', '!=', 'tour_showcase')
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->with(['location', 'category'])
            ->get()->map(fn (Property $property) => [
                'title' => $property->title,
                'slug' => $property->slug,
                'city' => $property->location->city,
                'address' => $property->address,
                'cover_image' => $property->cover_image,
                'currency' => $currencyFormatter->displayCurrency($property->currency),
                'price' => $currencyFormatter->convert($property->price, $property->currency),
                'latitude' => $property->latitude,
                'longitude' => $property->longitude,
                'bedrooms' => $property->bedrooms,
                'bathrooms' => $property->bathrooms,
                'type' => $property->category->name,
            ]);

        return view('properties.index', [
            'properties' => $query->paginate(9)->withQueryString(),
            'mapListings' => $mapListings,
            'filters' => $filters,
            'displayCurrency' => $preferredCurrency,
            'categories' => PropertyCategory::orderBy('name')->get(),
            'locations' => Location::orderBy('city')->get(),
        ]);
    }

    public function show(Property $property): View
    {
        abort_unless($property->is_published && $property->status !== 'draft', 404);
        $property->load(['location', 'category', 'agent.user', 'images', 'amenities', 'deal', 'tour.scenes']);
        $user = Auth::user();

        if ($user) {
            DB::table('recently_viewed_properties')->updateOrInsert(
                ['user_id' => $user->id, 'property_id' => $property->id],
                ['viewed_at' => now()],
            );
        }

        return view('properties.show', [
            'property' => $property,
            'similar' => $property->status === 'tour_showcase'
                ? collect()
                : Property::published()->with(['location', 'category'])
                    ->where('status', '!=', 'tour_showcase')
                    ->where('id', '!=', $property->id)
                    ->where('location_id', $property->location_id)->take(3)->get(),
            'isFavorite' => $user?->favoriteProperties()->whereKey($property->id)->exists() ?? false,
            'isCompared' => $user?->comparedProperties()->whereKey($property->id)->exists() ?? false,
        ]);
    }

    public function deals(): View
    {
        return view('deals.index', [
            'deals' => Deal::query()->with(['property.location', 'property.category'])
                ->where('is_published', true)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->whereHas('property', fn ($query) => $query->published())
                ->orderByDesc('is_featured')->latest()->paginate(9),
        ]);
    }

    public function architecture(): View
    {
        return view('architecture.index', [
            'stories' => ArchitecturalStory::query()->where('is_published', true)->latest()->paginate(8),
        ]);
    }

    public function compare(): View
    {
        $properties = Auth::check()
            ? Auth::user()->comparedProperties()->where('properties.status', '!=', 'tour_showcase')
                ->with(['location', 'category', 'amenities'])->get()
            : collect();
        $rentalBenchmarks = $properties->mapWithKeys(function (Property $property) {
            $annualRent = Property::published()->where('location_id', $property->location_id)
                ->where('purpose', 'rent')->where('status', 'available')->avg('price');

            return [$property->id => $annualRent];
        });

        return view('properties.compare', compact('properties', 'rentalBenchmarks'));
    }

    public function toggleFavorite(Property $property): RedirectResponse
    {
        abort_unless($property->is_published, 404);
        Auth::user()->favoriteProperties()->toggle($property->id);

        return back()->with('success', 'Your saved properties have been updated.');
    }

    public function toggleComparison(Property $property): RedirectResponse
    {
        abort_unless($property->is_published, 404);
        abort_unless($property->status !== 'tour_showcase', 404);
        $user = Auth::user();
        $alreadyAdded = $user->comparedProperties()->whereKey($property->id)->exists();

        if (! $alreadyAdded && $user->comparedProperties()->count() >= 4) {
            return back()->with('error', 'Compare up to four properties at a time.');
        }

        $user->comparedProperties()->toggle($property->id);

        return back()->with('success', 'Your comparison list has been updated.');
    }

    public function removeComparison(Property $property): RedirectResponse
    {
        Auth::user()->comparedProperties()->detach($property->id);

        return back()->with('success', 'The property has been removed from your comparison list.');
    }

    public function clearComparison(): RedirectResponse
    {
        Auth::user()->comparedProperties()->detach();

        return back()->with('success', 'Your comparison list has been cleared.');
    }

    public function requestViewing(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->status !== 'tour_showcase', 404);
        $data = $request->validate([
            'requested_for' => ['nullable', 'date', 'after:now'],
            'message' => ['nullable', 'string', 'max:1500'],
        ]);
        $request->user()->viewingRequests()->create([
            'property_id' => $property->id,
            'requested_for' => $data['requested_for'] ?? null,
            'message' => $data['message'] ?? null,
        ]);

        return back()->with('success', 'Your private viewing request has been sent.');
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        DB::table('newsletters')->updateOrInsert(
            ['email' => Str::lower($data['email'])],
            ['subscribed_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        );

        return back()->with('success', 'You are on the list. Look out for a note from Élite.');
    }
}
