<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Amenity;
use App\Models\ArchitecturalStory;
use App\Models\Deal;
use App\Models\Location;
use App\Models\Portfolio;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyInquiry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RealEstateSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect(['admin', 'agent', 'client'])
            ->mapWithKeys(fn (string $name) => [$name => Role::firstOrCreate(['name' => $name])]);

        $admin = User::updateOrCreate(['email' => 'admin@elite.test'], [
            'name' => 'Élite Administrator',
            'password' => 'password',
            'role_id' => $roles['admin']->id,
        ]);
        $client = User::updateOrCreate(['email' => 'client@elite.test'], [
            'name' => 'Alexandra Morgan',
            'password' => 'password',
            'role_id' => $roles['client']->id,
        ]);

        $locations = [];
        foreach ([
            ['Dubai', 'United Arab Emirates', 25.2048, 55.2708, 'photo-1512453979798-5ea266f8880c'],
            ['London', 'United Kingdom', 51.5072, -0.1276, 'photo-1513635269975-59663e0ac1ad'],
            ['Monaco', 'Monaco', 43.7384, 7.4246, 'photo-1498307833015-e7b400441eb8'],
            ['New York', 'United States', 40.7128, -74.0060, 'photo-1511818966892-d7d671e672a2'],
            ['Paris', 'France', 48.8566, 2.3522, 'photo-1499856871958-5b9627545d1a'],
            ['Zurich', 'Switzerland', 47.3769, 8.5417, 'photo-1510798831971-661eb04b3739'],
            ['Pristina', 'Kosovo', 42.6629, 21.1655, 'photo-1564501049412-61c2a3083791'],
            ['Peja', 'Kosovo', 42.6593, 20.2887, 'photo-1449844908441-8829872d2607'],
            ['Tirana', 'Albania', 41.3275, 19.8187, 'photo-1570129477492-45c003edd2be'],
            ['Durres', 'Albania', 41.3231, 19.4547, 'photo-1512917774080-9991f1c4c750'],
            ['Vlore', 'Albania', 40.4660, 19.4897, 'photo-1600607687920-4e2a09cf159d'],
            ['Lisbon', 'Portugal', 38.7223, -9.1393, 'photo-1502672260266-1c1ef2d93688'],
            ['Milan', 'Italy', 45.4642, 9.1900, 'photo-1600566753086-00f18fb6b3ea'],
            ['Athens', 'Greece', 37.9838, 23.7275, 'photo-1600210492486-724fe5c67fb0'],
            ['Vienna', 'Austria', 48.2082, 16.3738, 'photo-1600607688969-a5bfcd646154'],
            ['Copenhagen', 'Denmark', 55.6761, 12.5683, 'photo-1600585154340-be6161a56a0c'],
            ['Singapore', 'Singapore', 1.3521, 103.8198, 'photo-1600566753190-17f0baa2a6c3'],
            ['Bali', 'Indonesia', -8.4095, 115.1889, 'photo-1613490493576-7fde63acd811'],
            ['Miami', 'United States', 25.7617, -80.1918, 'photo-1600047509807-ba8f99d2cdde'],
        ] as [$city, $country, $lat, $lng, $photo]) {
            $locations[$city] = Location::updateOrCreate(['slug' => Str::slug($city)], [
                'city' => $city,
                'country' => $country,
                'latitude' => $lat,
                'longitude' => $lng,
                'image' => $this->photo($photo, 1200),
                'description' => "A considered collection of exceptional residences in {$city}.",
            ]);
        }

        $categories = [];
        foreach (['Villa', 'Penthouse', 'Apartment', 'Estate', 'Townhouse'] as $name) {
            $categories[$name] = PropertyCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }

        $amenities = collect([
            'Infinity pool', 'Private terrace', 'Sea views', 'Concierge',
            'Private lift', 'Wine cellar', 'Garden', 'Smart home',
            'Wellness suite', 'Secure parking',
        ])->mapWithKeys(fn (string $name) => [$name => Amenity::firstOrCreate(['name' => $name])]);

        $agents = [];
        $agentNames = [
            'Sofia Laurent', 'Oliver Bennett', 'Amara Okafor', 'Luca Moretti',
            'Camille Dubois', 'James Whitmore', 'Nadia Rahman', 'Ethan Cole',
        ];
        foreach ($agentNames as $index => $name) {
            $user = User::updateOrCreate(['email' => 'agent'.($index + 1).'@elite.test'], [
                'name' => $name,
                'password' => 'password',
                'role_id' => $roles['agent']->id,
            ]);
            $agents[] = Agent::updateOrCreate(['user_id' => $user->id], [
                'title' => ['Senior Property Advisor', 'Director, Private Estates', 'International Real Estate Advisor'][$index % 3],
                'bio' => "A trusted guide to {$name}'s market, with a personal approach to exceptional homes.",
                'photo' => $this->photo('photo-1551836022-d5d88e9218df', 640),
                'office' => ['Dubai', 'London', 'Monaco', 'New York', 'Paris', 'Zurich'][$index % 6],
                'languages' => ['English · French', 'English · Arabic', 'English · Italian'][$index % 3],
                'rating' => 4.8 + ($index % 3) / 10,
                'sales_count' => 18 + $index * 7,
            ]);
        }

        $homes = [
            ['A horizon above the city', 'Dubai', 'Villa', 'Dubai Hills', 6850000, 5, 6, 624, 'photo-1600607687939-ce8a6c25118c'],
            ['The quiet geometry', 'Dubai', 'Penthouse', 'Downtown Dubai', 4200000, 3, 4, 294, 'photo-1600607687920-4e2a09cf159d'],
            ['A house in the garden', 'London', 'Townhouse', 'Notting Hill', 8750000, 5, 4, 418, 'photo-1600210492486-724fe5c67fb0'],
            ['The Belgravia residence', 'London', 'Apartment', 'Belgravia', 5250000, 3, 3, 226, 'photo-1600566753086-00f18fb6b3ea'],
            ['Villa des Pins', 'Monaco', 'Villa', 'Saint-Roman', 18200000, 6, 7, 790, 'photo-1600607687644-c7171b42498f'],
            ['A private address on the water', 'Monaco', 'Penthouse', 'Larvotto', 12900000, 4, 4, 352, 'photo-1600607687939-ce8a6c25118c'],
            ['The light of Tribeca', 'New York', 'Penthouse', 'Tribeca', 7650000, 3, 3, 278, 'photo-1600607687920-4e2a09cf159d'],
            ['The townhouse on West 11th', 'New York', 'Townhouse', 'West Village', 11200000, 5, 5, 512, 'photo-1600210492486-724fe5c67fb0'],
            ['A Parisian pied-à-terre', 'Paris', 'Apartment', 'Saint-Germain-des-Prés', 3650000, 2, 2, 154, 'photo-1600566753086-00f18fb6b3ea'],
            ['The hôtel particulier', 'Paris', 'Estate', 'Le Marais', 14900000, 6, 5, 624, 'photo-1600607687644-c7171b42498f'],
            ['The Alpine perspective', 'Zurich', 'Villa', 'Zürichberg', 5800000, 4, 4, 378, 'photo-1600607687939-ce8a6c25118c'],
            ['A residence in the old town', 'Zurich', 'Apartment', 'Niederdorf', 2950000, 3, 2, 166, 'photo-1600607687920-4e2a09cf159d'],
            ['The Palm signature', 'Dubai', 'Villa', 'Palm Jumeirah', 24500000, 7, 8, 1040, 'photo-1600607687644-c7171b42498f'],
            ['A study in soft light', 'London', 'Apartment', 'Kensington', 4100000, 3, 3, 208, 'photo-1600566753086-00f18fb6b3ea'],
            ['Villa Azur', 'Monaco', 'Estate', 'La Rousse', 21800000, 7, 8, 980, 'photo-1600210492486-724fe5c67fb0'],
            ['The skyline collection', 'New York', 'Apartment', 'Chelsea', 2450000, 2, 2, 142, 'photo-1600607687939-ce8a6c25118c'],
            ['Courtyard in the 7th', 'Paris', 'Townhouse', 'Rive Gauche', 6900000, 4, 3, 296, 'photo-1600607687920-4e2a09cf159d'],
            ['Lakeside, by design', 'Zurich', 'Penthouse', 'Seefeld', 8400000, 4, 4, 318, 'photo-1600607687644-c7171b42498f'],
            ['The desert modern', 'Dubai', 'Estate', 'Emirates Hills', 16800000, 6, 7, 920, 'photo-1600210492486-724fe5c67fb0'],
            ['A townhouse with a view', 'London', 'Townhouse', 'Hampstead', 7350000, 5, 4, 388, 'photo-1600566753086-00f18fb6b3ea'],
            ['The hidden courtyard', 'Dubai', 'Villa', 'Al Barari', 11200000, 5, 6, 710, 'photo-1600585154340-be6161a56a0c'],
            ['A private sky address', 'Dubai', 'Penthouse', 'Business Bay', 8650000, 4, 5, 438, 'photo-1600607687644-c7171b42498f'],
            ['The Kensington collection', 'London', 'Apartment', 'South Kensington', 4650000, 3, 3, 238, 'photo-1600566753190-17f0baa2a6c3'],
            ['A garden in the city', 'London', 'Townhouse', 'Chelsea', 9200000, 5, 4, 446, 'photo-1600607688969-a5bfcd646154'],
            ['Villa Montclair', 'Monaco', 'Villa', 'Monte-Carlo', 19500000, 6, 7, 825, 'photo-1600047509807-ba8f99d2cdde'],
            ['The Riviera retreat', 'Monaco', 'Estate', 'Cap d’Ail', 26400000, 7, 8, 1180, 'photo-1613490493576-7fde63acd811'],
            ['Above the city lights', 'New York', 'Penthouse', 'Midtown', 9850000, 4, 4, 362, 'photo-1600607687939-ce8a6c25118c'],
            ['The West Village atelier', 'New York', 'Apartment', 'West Village', 5250000, 3, 3, 224, 'photo-1600566752355-35792bedcfea'],
            ['A private Parisian address', 'Paris', 'Estate', 'Passy', 17300000, 6, 6, 742, 'photo-1600210492486-724fe5c67fb0'],
            ['The Zürichberg residence', 'Zurich', 'Villa', 'Zürichberg', 11200000, 5, 5, 690, 'photo-1600585154340-be6161a56a0c'],
            ['A home beside the Seine', 'Paris', 'Townhouse', 'Île Saint-Louis', 8950000, 4, 4, 320, 'photo-1600047509807-ba8f99d2cdde'],
            ['Terraces over the lake', 'Zurich', 'Apartment', 'Enge', 3980000, 3, 3, 205, 'photo-1600566753190-17f0baa2a6c3'],
            ['The Pristina penthouse', 'Pristina', 'Penthouse', 'Arberia', 485000, 3, 2, 210, 'photo-1600607687920-4e2a09cf159d'],
            ['The Rugova residence', 'Peja', 'Villa', 'Rugova', 620000, 5, 4, 420, 'photo-1600585154340-be6161a56a0c'],
            ['Tirana Sky Residence', 'Tirana', 'Penthouse', 'Blloku', 540000, 3, 3, 225, 'photo-1600607687939-ce8a6c25118c'],
            ['The Durrës waterfront villa', 'Durres', 'Villa', 'Full Waterfront', 890000, 5, 5, 510, 'photo-1613490493576-7fde63acd811'],
            ['A private address above the Ionian', 'Vlore', 'Estate', 'Radhime', 760000, 4, 4, 390, 'photo-1600210492486-724fe5c67fb0'],
            ['Lisbon light', 'Lisbon', 'Apartment', 'Chiado', 1350000, 3, 2, 188, 'photo-1600566753086-00f18fb6b3ea'],
            ['Casa Brera', 'Milan', 'Apartment', 'Brera', 1950000, 3, 3, 232, 'photo-1600607688969-a5bfcd646154'],
            ['The Acropolis collection', 'Athens', 'Penthouse', 'Kolonaki', 1480000, 3, 3, 248, 'photo-1600607687939-ce8a6c25118c'],
            ['Vienna garden residence', 'Vienna', 'Townhouse', 'Währing', 2380000, 5, 4, 365, 'photo-1600585154340-be6161a56a0c'],
            ['The Copenhagen waterfront', 'Copenhagen', 'Apartment', 'Nordhavn', 2100000, 3, 2, 178, 'photo-1600566753190-17f0baa2a6c3'],
            ['Marina Bay private house', 'Singapore', 'Villa', 'Sentosa Cove', 7600000, 5, 6, 620, 'photo-1600607687644-c7171b42498f'],
            ['Bali stone sanctuary', 'Bali', 'Estate', 'Seseh', 1850000, 4, 5, 480, 'photo-1600047509807-ba8f99d2cdde'],
            ['Miami Ocean House', 'Miami', 'Villa', 'Miami Beach', 6950000, 5, 6, 540, 'photo-1600607687920-4e2a09cf159d'],
        ];

        $properties = [];
        foreach ($homes as $index => [$title, $city, $type, $district, $price, $beds, $baths, $sqm, $photo]) {
            $slug = Str::slug($title);
            $isRent = in_array($index, [0, 5, 10, 15], true);
            $price = $isRent ? [0 => 680000, 5 => 480000, 10 => 240000, 15 => 210000][$index] : $price;
            $property = Property::updateOrCreate(['slug' => $slug], [
                'location_id' => $locations[$city]->id,
                'category_id' => $categories[$type]->id,
                'agent_id' => $agents[$index % count($agents)]->id,
                'title' => $title,
                'reference' => 'EE-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'property_type' => $type,
                'purpose' => $isRent ? 'rent' : (in_array($index, [1, 2], true) ? 'investment' : 'buy'),
                'status' => 'available',
                'address' => $district,
                'tagline' => ['A rare expression of place.', 'Designed for a life well lived.', 'An exceptional home, thoughtfully imagined.'][$index % 3],
                'description' => "A rare opportunity to experience {$title}, an exceptional {$type} in {$district}, {$city}. Thoughtfully composed around light, material and a deep connection to its setting, the residence brings together generous proportions, considered detailing and a remarkable sense of calm. Every room has been imagined for a life well lived, with private spaces to retreat and elegant rooms made for gathering.",
                'price' => $price,
                'currency' => match ($city) {
                    'Dubai' => 'AED',
                    'London' => 'GBP',
                    'Zurich' => 'CHF',
                    'Paris', 'Monaco', 'Pristina', 'Peja', 'Tirana', 'Durres', 'Vlore', 'Lisbon', 'Milan', 'Athens', 'Vienna', 'Copenhagen' => 'EUR',
                    default => 'USD',
                },
                'bedrooms' => $beds,
                'bathrooms' => $baths,
                'interior_sqm' => $sqm,
                'land_sqm' => $type === 'Villa' || $type === 'Estate' ? $sqm * 2 : null,
                'year_built' => 2017 + $index % 9,
                'latitude' => $locations[$city]->latitude + (($index % 3) - 1) * 0.008,
                'longitude' => $locations[$city]->longitude + (($index % 4) - 2) * 0.008,
                'cover_image' => $this->photo($photo, 1800),
                'is_featured' => $index < 6,
                'is_published' => true,
                'published_at' => now()->subDays($index),
            ]);
            PropertyImage::where('property_id', $property->id)->delete();
            foreach ([$photo, 'photo-1600607687939-ce8a6c25118c', 'photo-1600607687920-4e2a09cf159d'] as $position => $image) {
                PropertyImage::create([
                    'property_id' => $property->id,
                    'path' => $this->photo($image, 1800),
                    'caption' => $title,
                    'position' => $position,
                ]);
            }
            $property->amenities()->sync([
                $amenities['Private terrace']->id,
                $amenities['Smart home']->id,
                $amenities[($index % 2) ? 'Concierge' : 'Infinity pool']->id,
            ]);
            $properties[] = $property;
        }

        $deals = [];
        foreach (array_slice($properties, 0, 8) as $index => $property) {
            $deals[] = Deal::updateOrCreate(['property_id' => $property->id], [
                'original_price' => $property->price * (1.08 + ($index % 3) * .02),
                'asking_price' => $property->price,
                'deal_type' => $index % 2 ? 'investment_opportunity' : 'price_reduction',
                'description' => 'A discreet opportunity, selected by our advisors for its enduring appeal and exceptional value.',
                'expires_at' => now()->addDays(18 + $index),
                'is_featured' => $index < 3,
                'is_published' => true,
            ]);
        }

        $portfolio = Portfolio::firstOrCreate(
            ['user_id' => $client->id],
            ['name' => 'Alexandra’s collection'],
        );
        $portfolio->properties()->syncWithoutDetaching([
            $properties[3]->id => [
                'purchase_price' => 4850000,
                'current_value' => 5250000,
                'monthly_rent' => 14500,
                'annual_expenses' => 36000,
                'currency' => $properties[3]->currency,
            ],
        ]);
        $client->favoriteProperties()->syncWithoutDetaching([$properties[1]->id]);
        $client->comparedProperties()->syncWithoutDetaching([$properties[4]->id]);
        $client->savedDeals()->syncWithoutDetaching([$deals[1]->id]);
        $client->viewingRequests()->updateOrCreate(
            ['property_id' => $properties[0]->id],
            [
                'requested_for' => now()->addDays(6)->setTime(11, 0),
                'status' => 'pending',
                'message' => 'A private viewing requested by our demonstration client.',
            ],
        );
        PropertyInquiry::firstOrCreate(
            ['property_id' => $properties[0]->id, 'email' => $client->email],
            [
                'user_id' => $client->id,
                'agent_id' => $properties[0]->agent_id,
                'name' => $client->name,
                'phone' => '+1 212 555 0146',
                'message' => 'Please share additional details about the residence and arrange a private introduction.',
            ],
        );
        $client->recentProperties()->syncWithoutDetaching([
            $properties[0]->id => ['viewed_at' => now()->subHours(5)],
            $properties[3]->id => ['viewed_at' => now()->subDay()],
        ]);

        foreach (array_slice($properties, 0, 4) as $index => $property) {
            ArchitecturalStory::updateOrCreate(['slug' => 'the-art-of-'.$property->slug], [
                'property_id' => $property->id,
                'title' => ['The art of arriving', 'A quieter kind of grandeur', 'Rooms for a life well lived', 'In conversation with light'][$index],
                'eyebrow' => 'ARCHÉ · THE PRIVATE COLLECTION',
                'excerpt' => 'An architectural study in restraint, material and the poetry of place.',
                'body' => $property->description,
                'cover_image' => $property->cover_image,
                'architect' => ['Studio MK27', 'John Pawson', 'Norm Architects', 'Olson Kundig'][$index],
                'is_published' => true,
            ]);
        }
    }

    private function photo(string $id, int $width): string
    {
        return "https://images.unsplash.com/{$id}?auto=format&fit=crop&w={$width}&q=85";
    }
}
