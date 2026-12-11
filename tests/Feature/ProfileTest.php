<?php

namespace Tests\Feature;

/** Every user gets a profile page built around what the account is linked to. */
class ProfileTest extends SeededTestCase
{
    public function test_a_teacher_sees_his_staff_file_and_classes(): void
    {
        $this->greenfield();
        $teacher = $this->user('teacher@greenfield.test');
        $staff = $teacher->staffMember;

        $this->actingAs($teacher)->get(route('profile'))->assertOk()
            ->assertSee(__('Staff file'))->assertSee($staff->staff_number)
            ->assertSee(__('Personal information'))->assertSee(__('Change password'));
    }

    public function test_a_parent_sees_his_children(): void
    {
        $this->greenfield();
        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();

        $this->actingAs($parent)->get(route('profile'))->assertOk()
            ->assertSee(__('My children'))->assertSee($child->full_name)->assertSee($child->matricule)
            ->assertDontSee(__('Staff file'));
    }

    public function test_the_school_admin_and_the_super_admin_open_their_profile(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin())->get(route('profile'))->assertOk()->assertSee(__('Member since'));
        $this->actingAs($this->user('superadmin@siges.test'))->get(route('profile'))->assertOk()->assertSee(__('Super Administrator'));
    }

    public function test_a_channel_switched_off_by_the_school_keeps_the_users_choice(): void
    {
        $school = $this->greenfield();
        $school->update(['settings' => array_merge($school->settings ?? [], ['notify_sms' => false])]);
        $teacher = $this->user('teacher@greenfield.test');
        $teacher->update(['notification_channels' => ['mail', 'sms']]);

        $this->actingAs($teacher)->get(route('profile'))->assertOk()->assertSee(__('Switched off by the school'));
        // The browser does not send the disabled box; the hidden field keeps "sms".
        $this->put(route('profile'), ['name' => $teacher->name, 'locale' => 'en', 'channels' => ['mail', 'sms']])->assertRedirect();
        $this->assertSame(['mail', 'sms'], $teacher->fresh()->notification_channels);
    }
}
