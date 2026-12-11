<?php

namespace App\Http\Controllers;

use App\Domain\Staff\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load('roles');
        $school = tenant()->school();
        $year = $school?->activeYear();

        // What the account is linked to: a staff file, a student file and/or a guardian.
        $staff = $user->staffMember?->load('subjects');
        $student = $user->student;
        $guardian = $user->guardian;

        return view('profile', [
            'user' => $user,
            'school' => $school,
            'year' => $year,
            'staff' => $staff,
            'assignments' => $staff && $year
                ? TeacherAssignment::with('schoolClass', 'subject')->where('academic_year_id', $year->id)->where('staff_member_id', $staff->id)->get()->sortBy('schoolClass.name')
                : collect(),
            'student' => $student,
            'enrollment' => $student && $year ? $student->enrollments()->with('schoolClass')->where('academic_year_id', $year->id)->first() : null,
            'children' => $guardian
                ? $guardian->students()->with(['enrollments' => fn ($q) => $year ? $q->with('schoolClass')->where('academic_year_id', $year->id) : $q->whereRaw('1 = 0')])->orderBy('first_name')->get()
                : collect(),
            // Channels the school has switched on (in-app notifications are always on).
            'schoolChannels' => [
                'mail' => (bool) ($school?->setting('notify_mail') ?? true),
                'sms' => (bool) ($school?->setting('notify_sms') ?? true),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'locale' => ['required', Rule::in(array_keys(config('siges.locales')))],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ().-]{6,}$/'],
            'channels' => ['array'],
            'channels.*' => [Rule::in(['mail', 'sms'])],
        ]);
        $user->fill([
            'name' => $data['name'], 'locale' => $data['locale'], 'phone' => $data['phone'] ?? null,
            'notification_channels' => array_values($data['channels'] ?? []),
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->must_change_password = false;
        }
        $user->save();

        return back()->with('success', __('Profile updated.'));
    }

    public function locale(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('siges.locales')), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
