<?php

use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\RequireTenant;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SuperAdminOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ResolveTenant::class,
            \App\Http\Middleware\EnsurePasswordChanged::class,
            SetLocale::class,
            SecurityHeaders::class,
        ]);
        $middleware->alias([
            'tenant' => RequireTenant::class,
            'super' => SuperAdminOnly::class,
            'module' => EnsureModuleEnabled::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Business rule violations go back to the form with a readable message.
        $exceptions->render(function (BusinessRuleViolation $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'details' => $e->details], 422);
            }

            // A page that cannot be displayed goes to the dashboard (avoids redirect loops).
            $redirect = $request->isMethod('GET') ? redirect()->route('dashboard') : back()->withInput();

            return $redirect->with('error', $e->getMessage())->with('error_details', $e->details);
        });
    })->create();
