<?php

namespace Tests\Feature;

use App\Domain\Shared\Lifecycle\WorkflowGuide;

/** Workflows are explained in plain words: steps, meaning of the status, named actions and their effect. */
class WorkflowGuideTest extends SeededTestCase
{
    public function test_the_year_page_explains_its_steps_and_actions(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin())->get(route('academic-years.show', $this->year()))->assertOk()
            ->assertSee(__('Steps and status'))
            ->assertSee('aria-current="step"', false)
            ->assertSee(WorkflowGuide::meaning('academic_year', 'active'))
            ->assertSee(__('Close the year'))
            ->assertSee(__('Every open period is closed and every enrolment is marked as completed. Report cards still in validation must be published first.'));
    }

    public function test_the_average_rules_page_explains_the_calculation(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin())->get(route('workflows.index'))->assertOk()
            ->assertSee(__('Average calculation'))->assertSee(__('How it works'))->assertSee(__('Example'))
            ->assertSee(__('Share of each kind of mark'));
        $this->get(route('workflows.create'))->assertOk()->assertSee(__('Who is it for?'));
    }

    public function test_every_explanation_is_translated_in_french(): void
    {
        $fr = json_decode(file_get_contents(resource_path('lang/fr.json')), true);
        foreach (WorkflowGuide::sentences() as $sentence) {
            $this->assertArrayHasKey($sentence, $fr, $sentence);
        }
    }
}
