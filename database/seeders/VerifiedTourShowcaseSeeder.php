<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use Illuminate\Database\Seeder;
use RuntimeException;

class VerifiedTourShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $pristina = Location::where('slug', 'pristina')->first();
        if (! $pristina) {
            throw new RuntimeException('Run RealEstateSeeder before adding the Prishtina tour showcase.');
        }

        $category = PropertyCategory::firstOrCreate(
            ['slug' => 'house'],
            ['name' => 'House'],
        );

        $showcases = [
            [
                'slug' => 'xk-house-prishtine-xk',
                'reference' => 'EE-TOUR-0001',
                'title' => 'XK House, Prishtine, XK',
                'model_id' => '7zYdkiyWBuj',
                'city' => 'Pristina',
                'country' => 'Kosovo',
                'location_slug' => 'pristina',
                'latitude' => 42.6629,
                'longitude' => 21.1655,
                'currency' => 'EUR',
                'tagline' => 'A public residential walkthrough · listing details unverified',
                'description' => 'This tour showcase features the public Matterport walkthrough titled “XK House, Prishtine, XK”. The tour is a residential home in Prishtina. Its current listing status, price, address and property specifications have not been independently verified. Tour hosted by Matterport.',
                'published_minutes_ago' => 6,
            ],
            [
                'slug' => 'modern-london-townhouse',
                'reference' => 'EE-TOUR-0002',
                'title' => 'Modern London Townhouse',
                'model_id' => 's1NC9yxyscL',
                'city' => 'London',
                'country' => 'United Kingdom',
                'location_slug' => 'london',
                'latitude' => 51.5072,
                'longitude' => -0.1276,
                'currency' => 'GBP',
                'tagline' => 'A public residential walkthrough in Chelsea, London · listing details unverified',
                'description' => 'This posh Chelsea, London townhouse includes a basement fit with its own living space, dining room, and wine cellar. Public Matterport walkthrough in London, United Kingdom; current listing status, price, address and specifications have not been independently verified.',
                'published_minutes_ago' => 5,
            ],
            [
                'slug' => 'villa-senja-bali',
                'reference' => 'EE-TOUR-0003',
                'title' => 'Villa Senja',
                'model_id' => 'm6f7xCZ7mtC',
                'city' => 'Bali',
                'country' => 'Indonesia',
                'location_slug' => 'bali',
                'latitude' => -8.4095,
                'longitude' => 115.1889,
                'currency' => 'USD',
                'tagline' => 'A public residential walkthrough in Gianyar, Bali · listing details unverified',
                'description' => 'A stunning single-floor tropical villa featuring an expansive lap pool, open-plan kitchen and dining, spa treatment room, and elegantly designed bedrooms with rice field views. Public Matterport walkthrough in Gianyar, Bali, Indonesia; current listing status, price, address and specifications have not been independently verified.',
                'published_minutes_ago' => 4,
            ],
            [
                'slug' => 'richard-landry-house-los-angeles',
                'reference' => 'EE-TOUR-0004',
                'title' => 'Richard Landry House',
                'model_id' => '4qeBN2RmKZD',
                'city' => 'Los Angeles',
                'country' => 'United States',
                'location_slug' => 'los-angeles',
                'latitude' => 34.0522,
                'longitude' => -118.2437,
                'currency' => 'USD',
                'tagline' => 'A public residential walkthrough in Los Angeles · listing details unverified',
                'description' => 'This house has bold, unique designs throughout and stunning outdoor living spaces with panoramic views of Los Angeles. Public Matterport walkthrough in Los Angeles, California; current listing status, price, address and specifications have not been independently verified.',
                'published_minutes_ago' => 3,
            ],
            [
                'slug' => 'modern-dutch-villa-den-bosch',
                'reference' => 'EE-TOUR-0005',
                'title' => 'Modern Dutch Villa',
                'model_id' => 'Afk2H8p8Gnd',
                'city' => "'s-Hertogenbosch",
                'country' => 'Netherlands',
                'location_slug' => 's-hertogenbosch',
                'latitude' => 51.6978,
                'longitude' => 5.3037,
                'currency' => 'EUR',
                'tagline' => "A public residential walkthrough in 's-Hertogenbosch · listing details unverified",
                'description' => "This villa was built on multiple levels against a dike, featuring modern styling, large picture windows, and vaulted ceilings. Public Matterport walkthrough in 's-Hertogenbosch, Netherlands; current listing status, price, address and specifications have not been independently verified.",
                'published_minutes_ago' => 2,
            ],
            [
                'slug' => 'villa-limoeiro-lagos-algarve',
                'reference' => 'EE-TOUR-0006',
                'title' => 'Villa Limoeiro, Lagos, Algarve',
                'model_id' => 'r5kJU31nT1D',
                'city' => 'Lagos',
                'country' => 'Portugal',
                'location_slug' => 'lagos',
                'latitude' => 37.1028,
                'longitude' => -8.6730,
                'currency' => 'EUR',
                'tagline' => 'A public residential walkthrough in Lagos, Algarve · listing details unverified',
                'description' => 'Villa Limoeiro is a contemporary design three bedroom, three bathroom luxury villa situated in Lagos. Public Matterport walkthrough in Lagos, Algarve, Portugal; current listing status, price, address and specifications have not been independently verified.',
                'published_minutes_ago' => 1,
            ],
            [
                'slug' => 'villa-palaiopoli-andros',
                'reference' => 'EE-TOUR-0007',
                'title' => 'Villa Palaiopoli, Andros',
                'model_id' => '7B3C1iPhcBx',
                'city' => 'Andros',
                'country' => 'Greece',
                'location_slug' => 'andros',
                'latitude' => 37.8333,
                'longitude' => 24.9333,
                'currency' => 'EUR',
                'tagline' => 'A public residential walkthrough in Andros, Greece · listing details unverified',
                'description' => 'Inspired by the island’s ancient town, this 2 bedroom, 2 bathroom villa offers views over the landscapes of Andros with private gardens and a private pool. Public Matterport walkthrough in Andros, Greece; current listing status, price, address and specifications have not been independently verified.',
                'published_minutes_ago' => 0,
            ],
        ];

        foreach ($showcases as $item) {
            $thumbnailUrl = "https://my.matterport.com/api/v2/player/models/{$item['model_id']}/thumb/?width=1440&height=810";
            $location = Location::where('slug', $item['location_slug'])
                ->orWhere(fn ($query) => $query->where('city', $item['city'])->where('country', $item['country']))
                ->first();

            if (! $location) {
                $location = Location::create([
                    'city' => $item['city'],
                    'country' => $item['country'],
                    'slug' => $item['location_slug'],
                    'latitude' => $item['latitude'],
                    'longitude' => $item['longitude'],
                    'image' => $thumbnailUrl,
                    'description' => "A considered collection of exceptional residences in {$item['city']}.",
                ]);
            }

            $property = Property::firstOrCreate(['slug' => $item['slug']], [
                'location_id' => $location->id,
                'category_id' => $category->id,
                'agent_id' => null,
                'title' => $item['title'],
                'reference' => $item['reference'],
                'property_type' => 'House',
                'purpose' => 'buy',
                'status' => 'tour_showcase',
                'address' => null,
                'tagline' => $item['tagline'],
                'description' => $item['description'],
                'price' => 0,
                'currency' => $item['currency'],
                'bedrooms' => 0,
                'bathrooms' => 0,
                'interior_sqm' => null,
                'land_sqm' => null,
                'year_built' => null,
                'latitude' => null,
                'longitude' => null,
                'cover_image' => $thumbnailUrl,
                'is_featured' => false,
                'is_published' => true,
                'published_at' => now()->subMinutes($item['published_minutes_ago']),
            ]);

            if ($property->cover_image === "https://my.matterport.com/api/v2/player/models/{$item['model_id']}/thumb/") {
                $property->update(['cover_image' => $thumbnailUrl]);
            }

            $property->tour()->firstOrCreate([], [
                'external_url' => "https://my.matterport.com/show/?m={$item['model_id']}",
                'is_published' => true,
            ]);
        }
    }
}
