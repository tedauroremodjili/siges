<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For pages guarded by no permission of their own: ->middleware('module:services').
 * Pages guarded by can:<permission> are already refused when the module is off.
 */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $school = tenant()->school();
        abort_if($school && ! $school->moduleEnabled($module), 403, __('This module is not enabled for this school.'));

        return $next($request);
    }
}
