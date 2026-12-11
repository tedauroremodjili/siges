<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** English by default; French (or any configured locale) from the user profile or the session. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('siges.locales'));
        $locale = $request->user()?->locale ?? $request->session()->get('locale') ?? config('app.locale');

        App::setLocale(in_array($locale, $supported, true) ? $locale : 'en');

        return $next($request);
    }
}
