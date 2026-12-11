<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A user signed in with a temporary password (student access slip) must choose his own before anything else. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->must_change_password && ! $request->routeIs('password.first', 'password.first.update', 'logout', 'locale')) {
            return $request->expectsJson()
                ? response()->json(['message' => __('Choose your own password first.')], 403)
                : redirect()->route('password.first');
        }

        return $next($request);
    }
}
