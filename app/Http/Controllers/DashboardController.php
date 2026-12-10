<?php

namespace App\Http\Controllers;

use App\Models\ArchitecturalStory;
use App\Models\Deal;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyInquiry;
use App\Models\User;
use App\Models\ViewingRequest;
use App\Models\ChatConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        return match ($request->user()->role?->name) {
            'admin' => $this->admin($request),
            'agent' => redirect()->route('agent.dashboard'),
            default => redirect()->route('client.dashboard'),
        };
    }

    public function client(Request $request): View
    {
        $user = $request->user();
        $portfolio = $user->portfolios()->with('properties')->first();

        return view('dashboards.client', [
            'user' => $user,
            'favorites' => $user->favoriteProperties()->with(['location', 'category'])->latest('favorites.created_at')->take(4)->get(),
            'recent' => $user->belongsToMany(Property::class, 'recently_viewed_properties')
                ->withPivot('viewed_at')->with(['location', 'category'])
                ->orderByDesc('recently_viewed_properties.viewed_at')->take(4)->get(),
            'viewings' => $user->viewingRequests()->with('property.location')->latest()->take(5)->get(),
            'portfolio' => $portfolio,
            'savedDeals' => $user->savedDeals()->with('property.location')->take(4)->get(),
        ]);
    }

    public function saveDeal(Request $request, Deal $deal): RedirectResponse
    {
        $request->user()->savedDeals()->toggle($deal->id);

        return back()->with('success', 'Opportunity saved to your private collection.');
    }

    public function addPortfolioProperty(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->status !== 'tour_showcase', 404);
        $data = $request->validate([
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'current_value' => ['required', 'numeric', 'min:0'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'annual_expenses' => ['nullable', 'numeric', 'min:0'],
        ]);
        $portfolio = $request->user()->portfolios()->firstOrCreate([], ['name' => 'My portfolio']);
        $portfolio->properties()->syncWithoutDetaching([
            $property->id => [
                'purchase_price' => $data['purchase_price'],
                'current_value' => $data['current_value'],
                'monthly_rent' => $data['monthly_rent'] ?? 0,
                'annual_expenses' => $data['annual_expenses'] ?? 0,
                'currency' => $property->currency,
            ],
        ]);

        return back()->with('success', 'Property added to your investment portfolio.');
    }

    public function removePortfolioProperty(Request $request, Property $property): RedirectResponse
    {
        $request->user()->portfolios()->first()?->properties()->detach($property->id);

        return back()->with('success', 'Property removed from your portfolio.');
    }

    public function cancelViewing(Request $request, ViewingRequest $viewing): RedirectResponse
    {
        abort_unless($viewing->user_id === $request->user()->id, 403);
        abort_unless($viewing->status === 'pending', 422, 'Only pending requests can be cancelled.');
        $viewing->update(['status' => 'cancelled']);

        return back()->with('success', 'Your viewing request has been cancelled.');
    }

    public function agent(Request $request): View
    {
        $agent = $request->user()->agent;
        abort_unless($agent, 403, 'An agent profile is required.');

        $properties = $agent->properties()->with(['location', 'category'])
            ->withCount(['inquiries', 'viewingRequests'])->latest()->paginate(8);

        return view('dashboards.agent', [
            'agent' => $agent,
            'properties' => $properties,
            'inquiries' => $agent->inquiries()->with('property')->latest()->take(5)->get(),
            'categories' => PropertyCategory::orderBy('name')->get(),
            'locations' => Location::orderBy('city')->get(),
            'totalViews' => DB::table('recently_viewed_properties')
                ->whereIn('property_id', $agent->properties()->select('id'))->count(),
            'viewingCount' => $agent->viewingRequests()->where('viewing_requests.status', 'pending')->count(),
            'viewingRequests' => $agent->viewingRequests()->with(['user', 'property'])
                ->where('viewing_requests.status', 'pending')->latest('viewing_requests.created_at')->take(8)->get(),
        ]);
    }

    public function admin(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:available,pending,sold,rented,draft,tour_showcase'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc'],
        ]);
        $propertyQuery = Property::with(['location', 'category', 'agent.user']);
        $propertyQuery->when($filters['q'] ?? null, fn ($query, $term) => $query
            ->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%")
                    ->orWhereHas('location', fn ($location) => $location->where('city', 'like', "%{$term}%"));
            }));
        $propertyQuery->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
        $propertyQuery->when($filters['location_id'] ?? null, fn ($query, $locationId) => $query->where('location_id', $locationId));
        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $propertyQuery->orderBy('price'),
            'price_desc' => $propertyQuery->orderByDesc('price'),
            default => $propertyQuery->latest(),
        };

        return view('dashboards.admin', [
            'userCount' => User::count(),
            'propertyCount' => Property::count(),
            'activeCount' => Property::where('status', 'available')->count(),
            'agentCount' => User::whereHas('role', fn ($query) => $query->where('name', 'agent'))->count(),
            'pendingViewings' => ViewingRequest::where('status', 'pending')->count(),
            'properties' => $propertyQuery->paginate(10)->withQueryString(),
            'propertyFilters' => $filters,
            'activity' => ViewingRequest::with(['user', 'property'])->latest()->take(6)->get(),
            'viewings' => ViewingRequest::with(['user', 'property'])->where('status', 'pending')->latest()->take(12)->get(),
            'allInquiries' => PropertyInquiry::with(['property', 'agent.user'])->latest()->take(10)->get(),
            'deals' => Deal::with('property.location')->latest()->take(6)->get(),
            'dealProperties' => Property::whereDoesntHave('deal')->orderBy('title')->get(['id', 'title', 'price', 'currency']),
            'categories' => PropertyCategory::withCount('properties')->orderBy('name')->get(),
            'locations' => Location::withCount('properties')->orderBy('city')->get(),
            'users' => User::with('role')->latest()->take(12)->get(),
            'marketLocations' => Location::withCount([
                'properties' => fn ($query) => $query->published()->where('status', 'available'),
            ])->orderBy('city')->get(),
            'stories' => ArchitecturalStory::latest()->take(8)->get(),
            'storyProperties' => Property::orderBy('title')->get(['id', 'title']),
            'chatConversations' => ChatConversation::with(['messages', 'user'])->latest()->take(20)->get(),
        ]);
    }

    public function updateViewing(Request $request, ViewingRequest $viewing): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:confirmed,cancelled']]);
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $ownsProperty = $user->agent?->properties()->whereKey($viewing->property_id)->exists();
        abort_unless($isAdmin || $ownsProperty, 403);
        abort_unless($viewing->status === 'pending', 422, 'Only pending appointments can be updated.');
        $viewing->update(['status' => $data['status']]);

        return back()->with('success', 'Appointment status updated.');
    }

    public function markInquiryRead(Request $request, PropertyInquiry $inquiry): RedirectResponse
    {
        $user = $request->user();
        $ownsProperty = $user->agent?->properties()->whereKey($inquiry->property_id)->exists();
        abort_unless($user->hasRole('admin') || $ownsProperty, 403);
        $inquiry->update(['read_at' => now()]);

        return back()->with('success', 'Inquiry marked as reviewed.');
    }
}
