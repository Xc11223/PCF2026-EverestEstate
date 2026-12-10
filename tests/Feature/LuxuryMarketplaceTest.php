<?php

namespace Tests\Feature;

use App\Models\Deal;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyInquiry;
use App\Models\User;
use App\Models\ViewingRequest;
use App\Support\CurrencyFormatter;
use Carbon\Carbon;
use Database\Seeders\DemoClientActivitySeeder;
use Database\Seeders\RealEstateSeeder;
use Database\Seeders\VerifiedTourShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LuxuryMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RealEstateSeeder::class);
    }

    public function test_home_and_marketplace_are_rendered_from_seeded_properties(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Find your place')
            ->assertSee(route('account.settings'))
            ->assertSee('Settings');
        $this->get(route('account.settings'))->assertRedirect(route('login'));
        $this->get('/properties?q=Dubai&min_price=6000000&sort=price_asc')
            ->assertOk()
            ->assertSee('The Palm signature')
            ->assertDontSee('The quiet geometry');
    }

    public function test_first_visit_entry_offers_sign_in_registration_and_guest_browsing(): void
    {
        $this->get(route('entry'))
            ->assertOk()
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertSee('Browse as Guest')
            ->assertSee('Welcome to Élite Estates');

        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $this->actingAs($client)->get(route('entry'))->assertRedirect(route('dashboard'));
    }

    public function test_property_detail_includes_gallery_and_financial_calculators(): void
    {
        $property = Property::where('slug', 'the-belgravia-residence')->firstOrFail();

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee('Mortgage estimate')
            ->assertSee('Rental yield');
    }

    public function test_property_without_a_real_tour_uses_its_gallery_only(): void
    {
        $property = Property::where('slug', 'the-belgravia-residence')->firstOrFail();

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('VIEW ALL PHOTOS')
            ->assertDontSee('Take Virtual Tour');
    }

    public function test_verified_tour_showcase_does_not_invent_listing_details(): void
    {
        $this->seed(VerifiedTourShowcaseSeeder::class);
        $property = Property::where('slug', 'xk-house-prishtine-xk')->firstOrFail();

        $this->assertDatabaseHas('property_tours', [
            'property_id' => $property->id,
            'external_url' => 'https://my.matterport.com/show/?m=7zYdkiyWBuj',
            'is_published' => true,
        ]);

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('Take Virtual Tour')
            ->assertSee('360° PUBLIC TOUR')
            ->assertSee('Price not provided')
            ->assertSee('listing status unverified')
            ->assertSee('specifications and current availability have not been independently verified')
            ->assertSee('Open the original Matterport tour')
            ->assertDontSee('Mortgage estimate')
            ->assertDontSee('VIEW ALL PHOTOS');

        $response = $this->get(route('properties.index'))->assertOk();
        $this->assertNotContains('xk-house-prishtine-xk', $response->viewData('mapListings')->pluck('slug')->all());
        $this->get('/properties?max_price=1000')->assertDontSee($property->title);
        $this->get(route('properties.index', ['q' => 'XK']))
            ->assertOk()
            ->assertSee('360° TOUR SHOWCASE')
            ->assertSee('Price not provided')
            ->assertDontSee('EUR 0');

        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $this->actingAs($client)
            ->post(route('properties.toggle-compare', $property))
            ->assertNotFound();
        $this->actingAs($client)
            ->post(route('properties.viewings.store', $property))
            ->assertNotFound();
        $this->actingAs($client)
            ->post(route('portfolio.properties.store', $property))
            ->assertNotFound();
        $this->post(route('properties.inquiries.store', $property))
            ->assertNotFound();

        config(['services.openai.key' => null]);
        $chatResponse = $this->postJson('/chatbot/message', [
            'message' => 'Find homes in Kosovo',
        ])->assertOk();
        $this->assertStringNotContainsString('XK House', $chatResponse->json('message'));

        $this->postJson('/chatbot/message', [
            'message' => 'Please contact me about viewing this home',
            'name' => 'Visitor',
            'email' => 'visitor@example.test',
            'property_slug' => $property->slug,
        ])->assertOk();
        $this->assertDatabaseMissing('property_inquiries', ['property_id' => $property->id]);

        $admin = User::where('email', 'admin@elite.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tour showcase');
    }

    public function test_verified_tour_showcase_seeder_adds_multiple_residential_house_tours(): void
    {
        $this->seed(VerifiedTourShowcaseSeeder::class);
        $this->seed(VerifiedTourShowcaseSeeder::class);

        $expectedTours = [
            ['slug' => 'xk-house-prishtine-xk', 'title' => 'XK House, Prishtine, XK', 'model' => '7zYdkiyWBuj'],
            ['slug' => 'modern-london-townhouse', 'title' => 'Modern London Townhouse', 'model' => 's1NC9yxyscL'],
            ['slug' => 'villa-senja-bali', 'title' => 'Villa Senja', 'model' => 'm6f7xCZ7mtC'],
            ['slug' => 'richard-landry-house-los-angeles', 'title' => 'Richard Landry House', 'model' => '4qeBN2RmKZD'],
            ['slug' => 'modern-dutch-villa-den-bosch', 'title' => 'Modern Dutch Villa', 'model' => 'Afk2H8p8Gnd'],
            ['slug' => 'villa-limoeiro-lagos-algarve', 'title' => 'Villa Limoeiro, Lagos, Algarve', 'model' => 'r5kJU31nT1D'],
            ['slug' => 'villa-palaiopoli-andros', 'title' => 'Villa Palaiopoli, Andros', 'model' => '7B3C1iPhcBx'],
        ];

        $this->assertSame(7, Property::where('status', 'tour_showcase')->count());

        foreach ($expectedTours as $tour) {
            $property = Property::where('slug', $tour['slug'])->firstOrFail();
            $this->assertDatabaseHas('property_tours', [
                'property_id' => $property->id,
                'external_url' => "https://my.matterport.com/show/?m={$tour['model']}",
                'is_published' => true,
            ]);

            $this->get(route('properties.show', $property))
                ->assertOk()
                ->assertSee('Take Virtual Tour')
                ->assertSee("https://my.matterport.com/show/?m={$tour['model']}", false)
                ->assertSee($tour['title'])
                ->assertSee('Price not provided');
        }
    }

    public function test_client_can_save_and_compare_a_property(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $property = Property::where('slug', 'the-belgravia-residence')->firstOrFail();

        $this->actingAs($client)
            ->post(route('properties.favorite', $property))
            ->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $client->id, 'property_id' => $property->id]);

        $this->post(route('properties.toggle-compare', $property))->assertRedirect();
        $this->assertDatabaseHas('property_comparisons', ['user_id' => $client->id, 'property_id' => $property->id]);
        $this->get(route('client.dashboard'))->assertOk()->assertSee('Saved residences.');
    }

    public function test_client_can_remove_a_property_or_clear_the_comparison_list(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $property = Property::where('slug', 'the-belgravia-residence')->firstOrFail();
        $otherProperty = Property::where('slug', 'the-townhouse-on-west-11th')->firstOrFail();
        $client->comparedProperties()->attach([$property->id, $otherProperty->id]);

        $this->actingAs($client)
            ->get(route('properties.compare'))
            ->assertOk()
            ->assertSee('compare-remove-button')
            ->assertSee('Are you sure you want to remove '.$property->title.'?')
            ->assertSee('Are you sure you want to clear all?')
            ->assertSee('data-compare-cancel', false)
            ->assertSee('button-remove')
            ->assertSee('Clear all');

        $this->delete(route('properties.remove-compare', $property))->assertRedirect();
        $this->assertDatabaseMissing('property_comparisons', ['user_id' => $client->id, 'property_id' => $property->id]);
        $this->assertDatabaseHas('property_comparisons', ['user_id' => $client->id, 'property_id' => $otherProperty->id]);

        $this->delete(route('properties.clear-compare'))->assertRedirect();
        $this->assertDatabaseMissing('property_comparisons', ['user_id' => $client->id]);
    }

    public function test_client_viewing_request_is_persisted(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $property = Property::where('slug', 'the-townhouse-on-west-11th')->firstOrFail();

        $this->actingAs($client)
            ->post(route('properties.viewings.store', $property), [
                'requested_for' => Carbon::now()->addWeek()->format('Y-m-d H:i:s'),
                'message' => 'I would like to arrange a private viewing.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('viewing_requests', [
            'user_id' => $client->id,
            'property_id' => $property->id,
            'status' => 'pending',
        ]);
    }

    public function test_demo_client_activity_seeder_adds_requests_and_inquiries_idempotently(): void
    {
        $this->seed(DemoClientActivitySeeder::class);

        $this->assertSame(11, ViewingRequest::count());
        $this->assertSame(13, PropertyInquiry::count());
        $this->assertDatabaseHas('viewing_requests', [
            'user_id' => User::where('email', 'client2@elite.test')->value('id'),
            'property_id' => Property::where('slug', 'the-belgravia-residence')->value('id'),
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('property_inquiries', [
            'email' => 'client6@elite.test',
            'name' => 'Grace Chen',
        ]);

        $this->seed(DemoClientActivitySeeder::class);
        $this->assertSame(11, ViewingRequest::count());
        $this->assertSame(13, PropertyInquiry::count());
    }

    public function test_agents_cannot_edit_other_agents_properties(): void
    {
        $agent = User::where('email', 'agent2@elite.test')->firstOrFail();
        $anotherAgentProperty = Property::where('agent_id', '!=', $agent->agent->id)->firstOrFail();

        $this->actingAs($agent)
            ->get(route('agent.properties.edit', $anotherAgentProperty))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_from_client_workspace(): void
    {
        $this->get(route('client.dashboard'))->assertRedirect(route('login'));
    }

    public function test_role_dashboards_render_for_their_owners(): void
    {
        $admin = User::where('email', 'admin@elite.test')->firstOrFail();
        $agent = User::where('email', 'agent1@elite.test')->firstOrFail();
        $client = User::where('email', 'client@elite.test')->firstOrFail();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Account access.');
        $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk()->assertSee('Property listings.');
        $this->actingAs($client)->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
        $this->get('/admin')->assertNotFound();
    }

    public function test_investment_intelligence_uses_live_collection_data(): void
    {
        $this->get(route('investment.index'))
            ->assertOk()
            ->assertSee('Return on investment.')
            ->assertSee('Dubai')
            ->assertSee('not independently verified');
    }

    public function test_registration_creates_a_client_account(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Client',
            'email' => 'new.client@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'new.client@example.test']);
        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
    }

    public function test_seeded_client_can_sign_in_and_reach_the_client_dashboard(): void
    {
        $this->post(route('login.store'), [
            'email' => 'client@elite.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::where('email', 'client@elite.test')->firstOrFail());
        $this->get(route('dashboard'))->assertRedirect(route('client.dashboard'));
    }

    public function test_portfolio_values_are_stored_with_the_listing_currency(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $property = Property::firstOrFail();

        $this->actingAs($client)->post(route('portfolio.properties.store', $property), [
            'purchase_price' => 650000,
            'current_value' => 700000,
            'monthly_rent' => 2500,
            'annual_expenses' => 4000,
        ])->assertRedirect();

        $this->assertDatabaseHas('portfolio_properties', [
            'property_id' => $property->id,
            'currency' => $property->currency,
        ]);
        $this->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee($property->currency.' · ILLUSTRATIVE ESTIMATES')
            ->assertSee('data-portfolio-chart', false);
    }

    public function test_agent_can_create_a_valid_property_listing(): void
    {
        $agent = User::where('email', 'agent1@elite.test')->firstOrFail();
        $location = Location::firstOrFail();
        $category = PropertyCategory::firstOrFail();

        $this->actingAs($agent)
            ->get(route('agent.properties.create'))
            ->assertOk()
            ->assertSee('Optional details')
            ->assertDontSee('name="property_type"', false)
            ->assertDontSee('name="status"', false);

        $this->actingAs($agent)->post(route('agent.properties.store'), [
            'title' => 'A newly considered residence',
            'description' => str_repeat('A considered home with generous light and a private garden. ', 2),
            'location_id' => $location->id,
            'category_id' => $category->id,
            'purpose' => 'buy',
            'price' => 1250000,
            'currency' => 'USD',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'interior_sqm' => 185,
            'cover_image' => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0',
        ])->assertRedirect(route('agent.dashboard'));

        $this->assertDatabaseHas('properties', [
            'title' => 'A newly considered residence',
            'agent_id' => $agent->agent->id,
            'location_id' => $location->id,
        ]);
        $newProperty = Property::where('title', 'A newly considered residence')->firstOrFail();
        $this->assertSame($category->name, $newProperty->property_type);
        $this->assertSame('available', $newProperty->status);
        $this->assertTrue($newProperty->is_published);
        $this->assertNotNull($newProperty->published_at);
        $this->get(route('properties.index'))
            ->assertOk()
            ->assertSeeInOrder(['A newly considered residence', 'A horizon above the city']);
    }

    public function test_admin_can_publish_a_deal_for_an_unlisted_property(): void
    {
        $admin = User::where('email', 'admin@elite.test')->firstOrFail();
        $property = Property::whereDoesntHave('deal')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.deals.store'), [
            'property_id' => $property->id,
            'original_price' => 1000000,
            'asking_price' => 900000,
            'deal_type' => 'limited_time',
            'expires_at' => Carbon::now()->addWeek()->toDateString(),
            'description' => 'A considered opportunity.',
        ])->assertRedirect();

        $this->assertDatabaseHas('deals', ['property_id' => $property->id, 'asking_price' => 900000]);

        $deal = Deal::where('property_id', $property->id)->firstOrFail();
        $this->patch(route('admin.deals.update', $deal), [
            'original_price' => 910000,
            'asking_price' => 895000,
            'deal_type' => 'limited_time',
            'expires_at' => Carbon::now()->addWeek()->toDateString(),
            'description' => 'Updated opportunity.',
            'is_featured' => 1,
            'is_published' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('properties', ['id' => $property->id, 'price' => 895000]);
    }

    public function test_account_preferences_change_language_and_converted_listing_currency(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();
        $property = Property::where('slug', 'the-belgravia-residence')->firstOrFail();

        $this->actingAs($client)->put(route('account.settings.update'), [
            'name' => $client->name,
            'email' => $client->email,
            'language' => 'sq',
            'currency' => 'EUR',
            'deal_notifications' => 1,
            'property_notifications' => 1,
        ])->assertRedirect();

        $this->assertSame('sq', $client->fresh()->preferences['language']);
        $this->get(route('home'))->assertOk()->assertSee('lang="sq"', false)->assertSee('Pronat');
        [$priceExpression, $currencyBindings] = app(CurrencyFormatter::class)
            ->sqlPriceExpression('properties.price', 'EUR');
        $convertedPrice = DB::table('properties')->where('id', $property->id)
            ->selectRaw($priceExpression.' AS converted_price', $currencyBindings)
            ->value('converted_price');
        $this->assertEqualsWithDelta(6113924.05, (float) $convertedPrice, 0.01);
        $this->assertTrue(DB::table('properties')->where('id', $property->id)
            ->whereRaw("{$priceExpression} >= ?", [...$currencyBindings, 6100000])
            ->whereRaw("{$priceExpression} <= ?", [...$currencyBindings, 6200000])
            ->exists());
        $listingResponse = $this->get(route('properties.index', [
            'q' => 'Belgravia',
            'min_price' => 6100000,
            'max_price' => 6200000,
            'sort' => 'price_asc',
        ]));
        $listingResponse->assertOk()->assertSee('The Belgravia residence')->assertSee('EUR 6,113,924');
        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('EUR 6,')
            ->assertDontSee('GBP 5,250,000');
    }

    public function test_account_settings_offers_all_five_supported_languages(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();

        $this->actingAs($client)->get(route('account.settings'))
            ->assertOk()
            ->assertSee('value="en"', false)
            ->assertSee('value="sq"', false)
            ->assertSee('value="de"', false)
            ->assertSee('value="zh_CN"', false)
            ->assertSee('value="es"', false)
            ->assertSee('English')
            ->assertSee('Shqip (Albanian)')
            ->assertSee('Deutsch (German)')
            ->assertSee('简体中文 (Chinese)')
            ->assertSee('Español (Spanish)');
    }

    public function test_additional_language_preferences_translate_navigation(): void
    {
        $client = User::where('email', 'client@elite.test')->firstOrFail();

        foreach ([
            ['de', 'de', 'Immobilien', 'Einstellungen'],
            ['zh_CN', 'zh-CN', '房产', '设置'],
            ['es', 'es', 'Propiedades', 'Ajustes'],
        ] as [$locale, $htmlLocale, $propertiesLabel, $settingsLabel]) {
            $this->actingAs($client)->put(route('account.settings.update'), [
                'name' => $client->name,
                'email' => $client->email,
                'language' => $locale,
                'currency' => 'local',
            ])->assertRedirect();

            $this->get(route('home'))->assertOk()
                ->assertSee('lang="'.$htmlLocale.'"', false)
                ->assertSee($propertiesLabel)
                ->assertSee($settingsLabel);
        }
    }

    public function test_admin_can_sign_in_with_the_seeded_password_and_use_dashboard_route(): void
    {
        $admin = User::where('email', 'admin@elite.test')->firstOrFail();
        $client = User::where('email', 'client@elite.test')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => 'admin@elite.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Account access.')
            ->assertSee('Management tools')
            ->assertSee('Edit stories and deals')
            ->assertSee('Architectural stories.')
            ->assertSee('<details class="admin-tools dashboard-block" id="admin-tools">', false);

        $adminHome = $this->actingAs($admin)->get(route('home'));
        $adminHome
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Settings')
            ->assertSee(route('account.settings'))
            ->assertSee(route('dashboard'))
            ->assertDontSee('Admin panel');
        $this->actingAs($client)->get(route('home'))->assertDontSee('Admin panel');
    }

    public function test_chatbot_answers_from_live_property_data(): void
    {
        config(['services.openai.key' => null]);

        $response = $this->postJson('/chatbot/message', [
            'message' => 'Find homes in Kosovo',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['conversation_id', 'message']);
        $this->assertStringContainsString('Pristina', $response->json('message'));
    }

    public function test_market_map_data_respects_the_current_location_filter(): void
    {
        $this->get(route('properties.index', ['q' => 'Kosovo']))
            ->assertOk()
            ->assertSee('window.eliteListings', false)
            ->assertSee('the-pristina-penthouse')
            ->assertDontSee('the-belgravia-residence');
    }

    public function test_chatbot_does_not_mistake_the_phrase_real_estate_for_an_estate_type(): void
    {
        config(['services.openai.key' => null]);

        $response = $this->postJson('/chatbot/message', [
            'message' => 'Find real estate in Kosovo',
        ])->assertOk();

        $this->assertStringContainsString('The Pristina penthouse', $response->json('message'));
        $this->assertStringContainsString('The Rugova residence', $response->json('message'));
    }

    public function test_chatbot_does_not_recommend_unrelated_properties_when_a_search_has_no_matches(): void
    {
        config(['services.openai.key' => null]);

        $this->postJson('/chatbot/message', [
            'message' => 'Find a 99 bedroom property',
        ])->assertOk()
            ->assertJsonPath('message', 'I couldn’t find available homes matching those details. Try another location, budget or room count.');
    }

    public function test_chatbot_uses_currency_conversion_for_explicit_budgets(): void
    {
        config(['services.openai.key' => null]);

        $response = $this->postJson('/chatbot/message', [
            'message' => 'Find homes in Kosovo under EUR 500k',
        ])->assertOk();

        $this->assertStringContainsString('The Pristina penthouse', $response->json('message'));
        $this->assertStringNotContainsString('The Rugova residence', $response->json('message'));
    }

    public function test_chatbot_asks_for_currency_before_using_an_ambiguous_budget(): void
    {
        config(['services.openai.key' => null]);

        $this->postJson('/chatbot/message', [
            'message' => 'Find homes under 500k',
        ])->assertOk()
            ->assertJsonPath('message', 'Which currency should I use for that budget? Our listings use several currencies.');
    }

    public function test_chatbot_conversations_cannot_be_accessed_by_another_user(): void
    {
        config(['services.openai.key' => null]);
        $admin = User::where('email', 'admin@elite.test')->firstOrFail();
        $client = User::where('email', 'client@elite.test')->firstOrFail();

        $conversation = $this->actingAs($admin)->postJson('/chatbot/message', [
            'message' => 'Hello',
        ])->assertOk()->json('conversation_id');

        $this->actingAs($client)->postJson('/chatbot/message', [
            'message' => 'Show me that conversation',
            'conversation_id' => $conversation,
        ])->assertNotFound();
    }

    public function test_seeder_populates_varied_residences(): void
    {
        $this->assertSame(45, Property::count());
        $this->assertDatabaseHas('properties', ['slug' => 'the-riviera-retreat', 'property_type' => 'Estate']);
        $this->assertDatabaseHas('properties', ['slug' => 'a-private-sky-address', 'property_type' => 'Penthouse']);
        $this->assertDatabaseHas('properties', ['slug' => 'the-pristina-penthouse', 'property_type' => 'Penthouse']);
        $this->assertDatabaseHas('properties', ['slug' => 'tirana-sky-residence', 'property_type' => 'Penthouse']);
        $this->assertDatabaseCount('property_tours', 0);
    }
}
