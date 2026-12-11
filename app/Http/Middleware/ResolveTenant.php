<?php

namespace App\Http\Middleware;

use App\Domain\School\Models\School;
use App\Domain\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current school for the request:
 *  - school users are bound to their own school, always;
 *  - the Super Administrator manages the platform only: he never works inside a school.
 */
class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $school = null;

        if ($user) {
            if (! $user->is_active) {
                Auth::logout();

                return redirect()->route('login')->withErrors(['email' => __('Your account is disabled.')]);
            }

            if ($user->isSuperAdmin()) {
                // The platform is his space: he never works inside a school.
                $school = null;
            } else {
                $school = $user->school;
                if (! $school || ! $school->is_active) {
                    Auth::logout();

                    return redirect()->route('login')->withErrors(['email' => __('Your school account is inactive.')]);
                }
            }
        }

        $this->tenant->set($school);
        View::share('currentSchool', $school);

        return $next($request);
    }
}
