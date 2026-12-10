<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function store(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->status !== 'tour_showcase', 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $property->loadMissing('agent');
        $property->inquiries()->create([
            ...$data,
            'user_id' => $request->user()?->id,
            'agent_id' => $property->agent?->id,
        ]);

        return back()->with('success', 'Thank you. A private property advisor will be in touch shortly.');
    }
}
