<?php

namespace Tests\Feature;

use App\Domain\School\Models\School;
use App\Domain\School\Modules\ModuleCatalogue;

/** The student / parent space is made of real pages, listed in the sidebar. */
class PortalPagesTest extends SeededTestCase
{
    public function test_every_page_of_the_student_space_opens_and_is_in_the_menu(): void
    {
        $this->greenfield();
        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();
        $this->actingAs($parent);

        $home = $this->get(route('portal.index'))->assertOk()->assertSee($child->matricule)->assertSee(__('My pages'));
        foreach (['portal.exams' => 'My exams', 'portal.timetable' => 'Timetable', 'portal.report-cards' => 'Report cards', 'portal.fees' => 'Fees'] as $route => $title) {
            $home->assertSee(route($route), false);
            $this->get(route($route))->assertOk()->assertSee(__($title));
        }
    }

    public function test_the_timetable_is_a_weekly_grid(): void
    {
        $this->greenfield();
        $this->actingAs($this->user('parent@greenfield.test'))->get(route('portal.timetable'))->assertOk()
            ->assertSee(day_name(1))->assertSee(__('Time'));
    }

    public function test_pages_of_a_switched_off_module_are_hidden_and_closed(): void
    {
        $school = $this->greenfield();
        $school->setEnabledModules(array_diff(ModuleCatalogue::keys(), ['finance']));
        $school->save();
        $parent = $this->user('parent@greenfield.test');

        $this->actingAs($parent)->get(route('portal.index'))->assertOk()->assertDontSee(route('portal.fees'), false);
        $this->get(route('portal.fees'))->assertNotFound();
    }
}
