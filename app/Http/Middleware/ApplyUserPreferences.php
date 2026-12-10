<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = data_get($request->user()?->preferences, 'language', 'en');
        $supportedLocales = array_keys(config('languages.options'));
        App::setLocale(in_array($locale, $supportedLocales, true) ? $locale : 'en');

        return $next($request);
    }
}
