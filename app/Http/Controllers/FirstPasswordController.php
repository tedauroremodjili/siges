<?php

namespace App\Http\Controllers;

use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** First sign-in with a password handed out by the school: the user chooses his own. */
class FirstPasswordController extends Controller
{
    public function edit(Request $request)
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.first-password');
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);
        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => __('Choose a password different from the temporary one.')]);
        }
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $audit->log('auth.first_password_set', $user);

        return redirect()->route('dashboard')->with('success', __('Your password is saved. Use it from now on.'));
    }
}
