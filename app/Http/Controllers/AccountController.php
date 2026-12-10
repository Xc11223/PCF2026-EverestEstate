<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('dashboards.settings', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'avatar' => ['nullable', 'image', 'max:4096'],
            'deal_notifications' => ['nullable', 'boolean'],
            'property_notifications' => ['nullable', 'boolean'],
            'language' => ['required', Rule::in(array_keys(config('languages.options')))],
            'currency' => ['required', 'in:local,USD,EUR,GBP,AED,CHF'],
        ]);
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('profiles', 'public');
        }
        $data['preferences'] = [
            'deal_notifications' => $request->boolean('deal_notifications'),
            'property_notifications' => $request->boolean('property_notifications'),
            'language' => $data['language'],
            'currency' => $data['currency'],
        ];
        unset($data['deal_notifications'], $data['property_notifications']);
        $user->update($data);

        return back()->with('success', __('Your account details have been updated.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Your password has been changed.');
    }
}
