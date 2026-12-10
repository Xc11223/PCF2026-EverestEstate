<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Property;
use Illuminate\View\View;

class InvestmentController extends Controller
{
    public function index(): View
    {
        $destinations = Location::with([
            'properties' => fn ($query) => $query->published()->where('status', 'available'),
        ])->orderBy('city')->get()->map(function (Location $location) {
            $saleListings = $location->properties->where('purpose', '!=', 'rent');
            $rentalListings = $location->properties->where('purpose', 'rent');
            $averagePrice = $saleListings->avg(fn (Property $property) => (float) $property->price);
            $averageSize = $saleListings->avg('interior_sqm');
            $averageAnnualRent = $rentalListings->avg(fn (Property $property) => (float) $property->price);

            return [
                'location' => $location,
                'currency' => $saleListings->first()?->currency ?? $rentalListings->first()?->currency ?? 'USD',
                'listing_count' => $saleListings->count(),
                'average_price' => $averagePrice,
                'average_size' => $averageSize,
                'price_per_sqm' => $averagePrice && $averageSize ? $averagePrice / $averageSize : null,
                'annual_rent' => $averageAnnualRent,
                'rental_count' => $rentalListings->count(),
            ];
        });

        return view('investment.index', [
            'destinations' => $destinations,
            'availableCount' => Property::published()->where('status', 'available')->count(),
            'saleCount' => Property::published()->where('status', 'available')->where('purpose', '!=', 'rent')->count(),
            'rentCount' => Property::published()->where('status', 'available')->where('purpose', 'rent')->count(),
        ]);
    }
}
