<?php

namespace App\Http\Controllers;

use App\Application\Student\StudentAccountService;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditLogger $audit)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        if ($user->school_id) {
            $audit->log('auth.login', $user);
        }

        if (! $user->isSuperAdmin() && $user->hasPermission('portal.view') && $user->roles->count() === $user->roles->whereIn('key', ['student', 'parent'])->count()) {
            return redirect()->route('portal.index');
        }

        return redirect()->intended(route('dashboard'));
    }

    /** Students sign in with their matricule alone. */
    public function loginStudent(Request $request, StudentAccountService $accounts, AuditLogger $audit)
    {
        $data = $request->validate(['matricule' => ['required', 'string', 'max:40']]);

        // Slows down anyone trying matricules one after the other from the same place.
        $key = 'student-login|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['matricule' => __('Too many attempts. Please try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)])])->onlyInput('matricule');
        }

        $user = $accounts->signInByMatricule($data['matricule']);
        if (is_string($user)) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['matricule' => $user])->onlyInput('matricule');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('auth.login_matricule', $user);

        return redirect()->route('portal.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
