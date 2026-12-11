<?php

namespace Tests\Feature;

use App\Domain\Staff\Models\StaffMember;

/** Staff list: names are plain text, every action sits in the actions column (view, edit, deactivate, delete). */
class StaffListActionsTest extends SeededTestCase
{
    private function fresh(): StaffMember
    {
        return StaffMember::create(['staff_number' => 'TMP-001', 'first_name' => 'Erreur', 'last_name' => 'Saisie', 'position' => 'Teacher', 'is_teacher' => true]);
    }

    public function test_the_list_shows_actions_and_no_name_link(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $member = $this->fresh();

        $page = $this->get(route('staff.index'))->assertOk();
        $page->assertDontSee('<a href="'.route('staff.show', $member).'">', false)
            ->assertSee(route('staff.show', $member), false)
            ->assertSee(route('staff.deactivate', $member), false)
            ->assertSee(route('staff.destroy', $member), false);
    }

    public function test_deactivate_records_the_departure_then_reactivate(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $member = $this->fresh();

        $this->post(route('staff.deactivate', $member))->assertSessionHasErrors('reason');
        $this->post(route('staff.deactivate', $member), ['reason' => 'End of contract'])->assertSessionHasNoErrors();
        $this->assertSame('left', $member->fresh()->status);
        $this->assertSame('End of contract', $member->statusHistory()->value('reason'));

        $this->get(route('staff.index', ['status' => 'left']))->assertSee('TMP-001')->assertSee(route('staff.reactivate', $member), false);
        $this->post(route('staff.reactivate', $member))->assertSessionHasNoErrors();
        $this->assertSame('active', $member->fresh()->status);
    }

    public function test_only_a_record_without_history_can_be_deleted(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());

        $member = $this->fresh();
        $this->delete(route('staff.destroy', $member))->assertRedirect(route('staff.index'));
        $this->assertNull(StaffMember::find($member->id));

        // A teacher with assignments keeps the record.
        $teacher = StaffMember::whereHas('assignments')->first() ?? StaffMember::where('is_teacher', true)->whereNotNull('user_id')->firstOrFail();
        $this->delete(route('staff.destroy', $teacher))->assertSessionHas('error');
        $this->assertNotNull(StaffMember::find($teacher->id));
    }

    public function test_a_teacher_cannot_delete_staff(): void
    {
        $this->greenfield();
        $member = $this->fresh();
        $this->actingAs($this->user('teacher@greenfield.test'))->delete(route('staff.destroy', $member))->assertForbidden();
    }
}
