<?php

namespace Tests\Feature;

use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** The ID photo of staff and students is offered on the forms, and stays optional. */
class PhotoTest extends SeededTestCase
{
    private function staffPayload(array $extra = []): array
    {
        return $extra + ['staff_number' => 'GSS-S900', 'first_name' => 'Awa', 'last_name' => 'NDIAYE', 'position' => 'Secretary', 'is_teacher' => 0];
    }

    public function test_the_forms_offer_an_optional_photo(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        foreach ([route('staff.create'), route('students.create')] as $url) {
            $this->get($url)->assertOk()->assertSee('name="photo"', false)->assertSee('enctype="multipart/form-data"', false)
                ->assertSee(__('optional'))->assertDontSee('name="photo" id="f-photo" accept="image/jpeg,image/png,image/webp" required', false);
        }
    }

    public function test_a_staff_member_is_saved_without_photo_then_with_one_then_without(): void
    {
        Storage::fake('local');
        $this->greenfield();
        $this->actingAs($this->admin());

        // Without photo: accepted.
        $this->post(route('staff.store'), $this->staffPayload())->assertRedirect()->assertSessionHasNoErrors();
        $member = StaffMember::where('staff_number', 'GSS-S900')->firstOrFail();
        $this->assertNull($member->photo_path);

        // Add a photo: stored and shown.
        $this->put(route('staff.update', $member), $this->staffPayload(['photo' => UploadedFile::fake()->image('awa.jpg', 300, 300)]))->assertSessionHasNoErrors();
        $first = $member->fresh()->photo_path;
        Storage::disk('local')->assertExists($first);
        $this->get(route('staff.show', $member))->assertOk()->assertSee('data:image/', false);

        // Saving again without a file keeps it; a new photo replaces the old file.
        $this->put(route('staff.update', $member), $this->staffPayload())->assertSessionHasNoErrors();
        $this->assertSame($first, $member->fresh()->photo_path);
        $this->put(route('staff.update', $member), $this->staffPayload(['photo' => UploadedFile::fake()->image('new.png')]))->assertSessionHasNoErrors();
        $second = $member->fresh()->photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);

        // Remove it.
        $this->put(route('staff.update', $member), $this->staffPayload(['remove_photo' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($member->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_a_student_photo_is_optional_and_a_wrong_file_is_refused(): void
    {
        Storage::fake('local');
        $this->greenfield();
        $this->actingAs($this->admin());
        $student = Student::firstOrFail();
        $data = ['last_name' => $student->last_name, 'first_name' => $student->first_name, 'matricule' => $student->matricule];

        $this->put(route('students.update', $student), $data + ['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->put(route('students.update', $student), $data + ['photo' => UploadedFile::fake()->image('me.jpg')])->assertSessionHasNoErrors();
        $this->assertNotNull($student->fresh()->photo_path);
        $this->get(route('students.edit', $student))->assertOk()->assertSee(__('Remove the current photo'));

        $this->put(route('students.update', $student), $data + ['remove_photo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($student->fresh()->photo_path);
    }
}
