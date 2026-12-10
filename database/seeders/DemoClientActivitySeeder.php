<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoClientActivitySeeder extends Seeder
{
    public function run(): void
    {
        $clientRole = Role::firstOrCreate(['name' => 'client']);
        $clientProfiles = [
            ['Isabella Rossi', 'client2@elite.test', '+39 02 5550 0102'],
            ['Noah Williams', 'client3@elite.test', '+1 202 555 0103'],
            ['Amira Haddad', 'client4@elite.test', '+971 4 555 0104'],
            ['Mateo Alvarez', 'client5@elite.test', '+34 91 555 0105'],
            ['Grace Chen', 'client6@elite.test', '+86 10 5555 0106'],
        ];
        $clients = [];

        foreach ($clientProfiles as [$name, $email, $phone]) {
            $clients[$email] = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'phone' => $phone,
                'password' => 'password',
                'role_id' => $clientRole->id,
            ]);
        }

        $requests = [
            ['client2@elite.test', 'the-belgravia-residence', 3, 10, 'Please arrange a private tour and share the floor plan in advance.'],
            ['client3@elite.test', 'a-horizon-above-the-city', 5, 14, 'We would like to view the residence during our visit to Dubai.'],
            ['client4@elite.test', 'villa-des-pins', 8, 11, 'Could we schedule a viewing for our family and discuss the garden?'],
            ['client5@elite.test', 'a-private-address-on-the-water', 4, 15, 'Please let us know the available viewing times and building amenities.'],
            ['client6@elite.test', 'the-light-of-tribeca', 6, 12, 'I am interested in a private appointment and details about the terrace.'],
            ['client2@elite.test', 'a-parisian-pied-a-terre', 9, 10, 'We will be in Paris next week and would appreciate a guided viewing.'],
            ['client3@elite.test', 'the-townhouse-on-west-11th', 7, 13, 'Please share availability for a weekend viewing.'],
            ['client4@elite.test', 'a-house-in-the-garden', 11, 11, 'Could you arrange a tour and provide information about the garden?'],
            ['client5@elite.test', 'the-quiet-geometry', 2, 16, 'I would like to see the penthouse and review the service details.'],
            ['client6@elite.test', 'the-palm-signature', 10, 9, 'Please coordinate a private tour while I am in Dubai.'],
        ];

        foreach ($requests as [$email, $slug, $daysAhead, $hour, $message]) {
            $client = $clients[$email];
            $property = $this->property($slug);

            $client->viewingRequests()->updateOrCreate(
                ['property_id' => $property->id],
                [
                    'requested_for' => now()->addDays($daysAhead)->setTime($hour, 0),
                    'status' => 'pending',
                    'message' => $message,
                ],
            );
        }

        $inquiries = [
            ['client2@elite.test', 'the-belgravia-residence', 'Could you send the floor plan and confirm whether a private viewing is available this week?', null],
            ['client2@elite.test', 'a-parisian-pied-a-terre', 'Please share the latest property details and any information about the building services.', 8],
            ['client3@elite.test', 'a-horizon-above-the-city', 'We are interested in the residence. Could you arrange a video tour before we travel?', null],
            ['client3@elite.test', 'the-townhouse-on-west-11th', 'Would you provide details on the recent renovations and local schools?', null],
            ['client4@elite.test', 'villa-des-pins', 'Please share additional photographs and details about the outdoor entertaining area.', null],
            ['client4@elite.test', 'a-house-in-the-garden', 'Could you confirm the garden dimensions and arrange a viewing for next month?', 3],
            ['client5@elite.test', 'a-private-address-on-the-water', 'I would appreciate details about the residence and the building amenities.', null],
            ['client5@elite.test', 'the-riviera-retreat', 'Please share the property brochure and information about the grounds.', null],
            ['client6@elite.test', 'the-light-of-tribeca', 'Could you send the floor plan and confirm the monthly building charges?', null],
            ['client6@elite.test', 'the-hidden-courtyard', 'I am interested in a private viewing and would like to understand the nearby amenities.', 12],
            ['client2@elite.test', 'the-alpine-perspective', 'Please let me know whether the home is available for a winter viewing.', null],
            ['client3@elite.test', 'the-palm-signature', 'Could you arrange a discreet introduction and share the latest availability?', null],
        ];

        foreach ($inquiries as [$email, $slug, $message, $reviewedHoursAgo]) {
            $client = $clients[$email];
            $property = $this->property($slug);

            PropertyInquiry::updateOrCreate(
                ['property_id' => $property->id, 'email' => $client->email],
                [
                    'user_id' => $client->id,
                    'agent_id' => $property->agent_id,
                    'name' => $client->name,
                    'phone' => $client->phone,
                    'message' => $message,
                    'read_at' => $reviewedHoursAgo === null ? null : now()->subHours($reviewedHoursAgo),
                ],
            );
        }
    }

    private function property(string $slug): Property
    {
        return Property::where('slug', $slug)->first()
            ?? throw new RuntimeException("Demo activity references missing property [{$slug}].");
    }
}
