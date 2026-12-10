<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyInquiry;
use App\Support\CurrencyFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'property_slug' => ['nullable', 'string', 'exists:properties,slug'],
        ]);

        $throttleKey = 'chatbot:'.($request->ip() ?? 'unknown');
        if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
            return response()->json(['error' => 'Please wait a moment before sending another message.'], 429);
        }
        RateLimiter::hit($throttleKey, 60);

        $conversationQuery = ChatConversation::query();
        if ($request->user()) {
            $conversationQuery->where('user_id', $request->user()->id);
        } else {
            $conversationQuery->whereNull('user_id')->where('session_id', $request->session()->getId());
        }

        $conversation = isset($data['conversation_id'])
            ? $conversationQuery->findOrFail($data['conversation_id'])
            : ChatConversation::create([
                'user_id' => $request->user()?->id,
                'session_id' => (string) ($request->session()->getId()),
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $data['message'],
        ]);

        $history = $conversation->messages()->latest()->take(10)->get()->reverse()
            ->map(fn (ChatMessage $message) => ['role' => $message->role, 'content' => $message->content])
            ->values();

        $properties = Property::published()->where('status', '!=', 'tour_showcase')
            ->with(['location', 'category', 'amenities'])
            ->latest('published_at')->take(100)->get();

        $propertyContext = $properties->map(fn (Property $property) => [
            'location_id' => $property->location_id,
            'title' => $property->title,
            'slug' => $property->slug,
            'address' => $property->address,
            'city' => $property->location->city,
            'country' => $property->location->country,
            'price' => (float) $property->price,
            'currency' => $property->currency,
            'purpose' => $property->purpose,
            'type' => $property->category->name,
            'property_type' => $property->property_type,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'interior_sqm' => $property->interior_sqm,
            'status' => $property->status,
            'amenities' => $property->amenities->pluck('name')->all(),
            'image' => $property->cover_image,
            'url' => url('/properties/'.$property->slug),
        ]);

        [$matches, $hasSearchFilters, $budgetNeedsCurrency] = $this->matchProperties($propertyContext, $data['message']);
        $assistantContext = $matches->map(function (array $property) {
            unset($property['location_id']);

            return $property;
        })->values();
        $answer = $this->answerQuestion($history, $assistantContext, $data['message'], $hasSearchFilters, $budgetNeedsCurrency);

        $assistantMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $answer,
            'metadata' => ['property_count' => $properties->count()],
        ]);

        $wantsViewing = preg_match('/\b(viewing|visit|contact|call|agent|appointment)\b/i', $data['message']);
        if ($wantsViewing && ! empty($data['email']) && ! empty($data['name'])) {
            $property = ! empty($data['property_slug'])
                ? Property::where('slug', $data['property_slug'])
                    ->where('status', '!=', 'tour_showcase')
                    ->first()
                : null;
            if ($property) {
                PropertyInquiry::create([
                    'property_id' => $property->id,
                    'user_id' => $request->user()?->id,
                    'agent_id' => $property->agent_id,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'message' => 'Qualified lead from AI chatbot: '.$data['message'],
                ]);
            }
        }

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => $assistantMessage->content,
        ]);
    }

    /**
     * @return array{0: Collection, 1: bool, 2: bool}
     */
    private function matchProperties(Collection $properties, string $message): array
    {
        $lowerMessage = Str::lower($message);
        $budget = $this->priceBounds($lowerMessage);
        $budgetCurrency = $budget ? $this->requestedCurrency($lowerMessage) : null;
        if ($budget && ! $budgetCurrency) {
            $preferredCurrency = app(CurrencyFormatter::class)->preferredCurrency();
            $budgetCurrency = $preferredCurrency === 'LOCAL' ? null : $preferredCurrency;
        }
        $budgetNeedsCurrency = $budget !== null && $budgetCurrency === null;
        if ($budgetCurrency && ! isset(config('currencies.usd_rates')[$budgetCurrency])) {
            $budgetCurrency = null;
            $budgetNeedsCurrency = true;
        }

        $matchedLocations = Location::query()->get(['id', 'city', 'country'])->filter(function (Location $location) use ($lowerMessage) {
            return collect([$location->city, $location->country])
                ->filter(fn (?string $name) => $name && mb_strlen($name) > 2)
                ->contains(fn (string $name) => str_contains($lowerMessage, Str::lower($name)));
        })->pluck('id');
        $matchedTypes = Property::published()->distinct()->pluck('property_type')
            ->merge(PropertyCategory::query()->pluck('name'))
            ->filter(function (?string $type) use ($lowerMessage) {
                if (! $type || mb_strlen($type) <= 2) return false;
                if (Str::lower($type) === 'estate' && preg_match('/\breal estate\b/', $lowerMessage)) return false;

                return str_contains($lowerMessage, Str::lower($type));
            })
            ->unique()
            ->values();
        $filtersApplied = $matchedLocations->isNotEmpty() || $matchedTypes->isNotEmpty() || $budget !== null;

        $matches = $properties->filter(function (array $property) use ($lowerMessage, $matchedLocations, $matchedTypes, $budget, $budgetCurrency, &$filtersApplied) {
            if ($matchedLocations->isNotEmpty()) {
                $filtersApplied = true;
                if (! $matchedLocations->contains($property['location_id'])) return false;
            }

            if ($matchedTypes->isNotEmpty()) {
                $filtersApplied = true;
                if (! $matchedTypes->contains($property['property_type'])
                    && ! $matchedTypes->contains($property['type'])) {
                    return false;
                }
            }

            preg_match('/(\d+)\s*(?:\+|plus)?\s*(?:bed(?:room)?s?|br)\b/', $lowerMessage, $bedrooms);
            if (! empty($bedrooms[1]) && (int) $property['bedrooms'] < (int) $bedrooms[1]) {
                $filtersApplied = true;
                return false;
            }
            if (! empty($bedrooms[1])) $filtersApplied = true;

            preg_match('/(\d+)\s*(?:\+|plus)?\s*bath(?:room)?s?\b/', $lowerMessage, $bathrooms);
            if (! empty($bathrooms[1]) && (int) $property['bathrooms'] < (int) $bathrooms[1]) {
                $filtersApplied = true;
                return false;
            }
            if (! empty($bathrooms[1])) $filtersApplied = true;

            if (preg_match('/\b(rent|rental|lease)\b/', $lowerMessage) && $property['purpose'] !== 'rent') {
                $filtersApplied = true;
                return false;
            }
            if (preg_match('/\b(buy|purchase|for sale)\b/', $lowerMessage) && $property['purpose'] !== 'buy') {
                $filtersApplied = true;
                return false;
            }

            if ($budget && $budgetCurrency) {
                $price = app(CurrencyFormatter::class)->convert($property['price'], $property['currency'], $budgetCurrency);
                if (($budget['minimum'] !== null && $price < $budget['minimum'])
                    || ($budget['maximum'] !== null && $price > $budget['maximum'])) {
                    return false;
                }
            }

            return true;
        });

        if ($matches->isEmpty() && $filtersApplied) {
            return [collect(), true, false];
        }

        return [$matches->take(4)->values(), $filtersApplied, $budgetNeedsCurrency];
    }

    /**
     * @return array{minimum: float|null, maximum: float|null}|null
     */
    private function priceBounds(string $message): ?array
    {
        if (preg_match('/\bbetween\s*(?:[$€£]|\b(?:aed|chf|eur|gbp|usd)\b)?\s*([\d,.]+)\s*(million|m|k)?\s+and\s*(?:[$€£]|\b(?:aed|chf|eur|gbp|usd)\b)?\s*([\d,.]+)\s*(million|m|k)?\b/i', $message, $range)) {
            return [
                'minimum' => $this->parseAmount($range[1], $range[2] ?? ''),
                'maximum' => $this->parseAmount($range[3], $range[4] ?? ''),
            ];
        }

        if (! preg_match('/\b(under|below|less than|up to|over|above|more than|budget(?: of)?)\s*(?:[$€£]|\b(?:aed|chf|eur|gbp|usd)\b)?\s*([\d,.]+)\s*(million|m|k)?\b/i', $message, $amount)) {
            return null;
        }

        $value = $this->parseAmount($amount[2], $amount[3] ?? '');
        $isMaximum = in_array($amount[1], ['under', 'below', 'less than', 'up to', 'budget', 'budget of'], true);

        return [
            'minimum' => $isMaximum ? null : $value,
            'maximum' => $isMaximum ? $value : null,
        ];
    }

    private function parseAmount(string $amount, string $unit): float
    {
        $value = (float) str_replace(',', '', $amount);
        $unit = Str::lower($unit);

        return $value * (in_array($unit, ['million', 'm'], true) ? 1000000 : ($unit === 'k' ? 1000 : 1));
    }

    private function requestedCurrency(string $message): ?string
    {
        if (preg_match('/\b(aed|chf|eur|gbp|usd)\b/i', $message, $match)) {
            return strtoupper($match[1]);
        }

        return match (true) {
            str_contains($message, '€'), (bool) preg_match('/\beuros?\b/', $message) => 'EUR',
            str_contains($message, '£'), (bool) preg_match('/\bpounds?\b/', $message) => 'GBP',
            str_contains($message, '$'), (bool) preg_match('/\bdollars?\b/', $message) => 'USD',
            (bool) preg_match('/\bdirhams?\b/', $message) => 'AED',
            (bool) preg_match('/\bfrancs?\b/', $message) => 'CHF',
            default => null,
        };
    }

    private function answerQuestion(Collection $history, Collection $propertyContext, string $message, bool $hasSearchFilters, bool $budgetNeedsCurrency): string
    {
        $apiKey = config('services.openai.key');
        $model = config('services.openai.model', 'gpt-4o-mini');
        $baseUrl = rtrim(config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $lowerMessage = Str::lower($message);

        if (preg_match('/\b(viewing|visit)\b/', $lowerMessage)) {
            return "I can help arrange a viewing. Open a property and use “Request a private viewing”, or tell me the property name and preferred date.";
        }
        if ($hasSearchFilters && $propertyContext->isEmpty()) {
            return 'I couldn’t find available homes matching those details. Try another location, budget or room count.';
        }
        if ($budgetNeedsCurrency) {
            return 'Which currency should I use for that budget? Our listings use several currencies.';
        }

        if ($apiKey) {
            try {
                $system = "You are a concise Élite Estates property assistant. "
                    ."Use only the supplied property JSON for listing facts. Do not invent prices, availability, features, URLs, or property details. "
                    ."Answer in at most 5 short lines. List at most 3 matching properties with title, city, price and URL. "
                    ."You may answer general website and buying-process questions without claiming property-specific facts. "
                    ."If no supplied listing matches, say so and ask one useful follow-up.";
                $messages = [['role' => 'system', 'content' => $system."\nMatching property data:\n".json_encode($propertyContext)]];
                foreach ($history as $item) {
                    $messages[] = ['role' => $item['role'] === 'assistant' ? 'assistant' : 'user', 'content' => $item['content']];
                }
                $response = Http::withToken($apiKey)
                    ->acceptJson()->timeout((int) config('services.openai.timeout', 25))
                    ->post($baseUrl.'/chat/completions', [
                        'model' => $model,
                        'temperature' => 0.3,
                        'messages' => $messages,
                    ]);
                if ($response->successful()) {
                    $answer = $response->json('choices.0.message.content');
                    if (is_string($answer) && trim($answer) !== '') return $answer;
                    Log::warning('The property assistant API returned an empty answer.');
                } else {
                    Log::warning('The property assistant API returned an unsuccessful response.', [
                        'status' => $response->status(),
                    ]);
                }
            } catch (\Illuminate\Http\Client\ConnectionException $exception) {
                Log::warning('The property assistant API connection failed.', [
                    'exception' => $exception::class,
                ]);
            }
        }

        $lines = $propertyContext->take(3)->map(fn ($property) =>
            $property['title'].' · '.$property['city'].' · '.$property['currency'].' '.number_format($property['price'], 0).' · '.$property['url']
        )->all();

        if ($lines === []) {
            return 'Tell me the location, budget or number of bedrooms you have in mind, and I’ll look for matching homes.';
        }

        return "Here are a few homes:\n".implode("\n", $lines)."\nWhich location or budget should I refine?";
    }
}
