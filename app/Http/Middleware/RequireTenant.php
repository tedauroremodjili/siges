<?php

namespace App\Http\Middleware;

use App\Domain\Shared\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** School-level pages belong to a school's own users: the Super Administrator stays on the platform. */
class RequireTenant
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->tenant->has()) {
            return redirect()->route('admin.schools.index')->with('error', __('This page belongs to a school: it is managed by its promoter and staff.'));
        }

        return $next($request);
    }
}
