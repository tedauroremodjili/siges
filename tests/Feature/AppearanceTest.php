<?php

namespace Tests\Feature;

use App\Domain\School\Branding\Theme;
use App\Domain\School\Models\School;
use App\Infrastructure\Branding\LogoPalette;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AppearanceTest extends SeededTestCase
{
    /** A PNG logo: mostly red with a blue band, on a white background. */
    private function logoPng(): string
    {
        $im = imagecreatetruecolor(100, 100);
        imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
        imagefilledrectangle($im, 10, 10, 90, 60, imagecolorallocate($im, 200, 30, 40));
        imagefilledrectangle($im, 10, 70, 90, 85, imagecolorallocate($im, 20, 60, 160));
        ob_start();
        imagepng($im);
        imagedestroy($im);

        return ob_get_clean();
    }

    private function settingsPayload(School $school, array $extra = []): array
    {
        $s = fn ($k) => $school->setting($k);

        return array_merge([
            'name' => $school->name, 'default_locale' => $school->default_locale, 'timezone' => $school->timezone,
            'currency' => $school->currency, 'grading_scale' => $school->grading_scale,
            'settings' => [
                'permanent_matricule_format' => $s('permanent_matricule_format'), 'annual_matricule_format' => $s('annual_matricule_format'),
                'absence_rule' => $s('absence_rule'), 'pass_mark' => $s('pass_mark'), 'ranking' => $s('ranking'),
                'average_decimals' => $s('average_decimals'), 'invoice_prefix' => $s('invoice_prefix'), 'receipt_prefix' => $s('receipt_prefix'),
                'progression_credits_percent' => $s('progression_credits_percent'), 'export_retention_days' => $s('export_retention_days'),
            ],
        ], $extra);
    }

    public function test_logo_palette_finds_the_brand_colours_and_ignores_white(): void
    {
        $palette = app(LogoPalette::class)->fromBinary($this->logoPng());

        $this->assertNotEmpty($palette);
        [$r, $g, $b] = Theme::rgb($palette[0]);
        $this->assertGreaterThan(150, $r);   // red first (largest area)
        $this->assertLessThan(80, $g);
        $this->assertNotContains('#ffffff', $palette);
        $this->assertCount(2, $palette);
    }

    public function test_theme_keeps_text_readable(): void
    {
        $theme = new Theme(primary: '#ffe066', sidebar: '#f5f5f5');
        $vars = $theme->variables();

        $this->assertGreaterThanOrEqual(4.5, Theme::contrast($vars['--primary'], '#ffffff')); // links on white
        $this->assertSame('#111827', $vars['--side-h']);                                      // dark text on a light menu
        $this->assertGreaterThanOrEqual(4.5, Theme::contrast($vars['--side-t'], '#f5f5f5'));
        $this->assertStringStartsWith(':root{--blue:#ffe066', $theme->css());
    }

    public function test_school_colours_are_saved_and_applied_to_the_workspace(): void
    {
        $school = School::where('code', 'GSS')->firstOrFail();

        $this->actingAs($this->admin())->put(route('settings'), $this->settingsPayload($school, [
            'appearance' => ['mode' => 'custom', 'primary' => '#7a1f5c', 'sidebar' => '#2b0f22', 'accent' => '#e05a9b', 'highlight' => '#f2c94c', 'show_logo' => '1'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame('#7a1f5c', Theme::for($school->fresh())->primary);
        $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->assertSee('--blue:#7a1f5c', false)->assertSee('--navy:#2b0f22', false);

        // Other schools keep their own colours.
        $this->assertTrue(Theme::for(new School)->isDefault());
    }

    public function test_invalid_colour_is_rejected(): void
    {
        $school = School::where('code', 'GSS')->firstOrFail();
        $this->actingAs($this->admin())->put(route('settings'), $this->settingsPayload($school, [
            'appearance' => ['primary' => 'red;}body{display:none'],
        ]))->assertSessionHasErrors('appearance.primary');
    }

    public function test_uploading_a_logo_can_rebuild_the_colours_from_it(): void
    {
        Storage::fake('public');
        $school = School::where('code', 'GSS')->firstOrFail();

        $this->actingAs($this->admin())->put(route('settings'), $this->settingsPayload($school, [
            'logo' => UploadedFile::fake()->createWithContent('logo.png', $this->logoPng()),
            'appearance' => ['mode' => 'custom', 'follow_logo' => '1', 'show_logo' => '1'],
        ]))->assertSessionHasNoErrors();

        $theme = Theme::for($school->fresh());
        $this->assertFalse($theme->isDefault());
        [$r] = Theme::rgb($theme->primary);
        $this->assertGreaterThan(100, $r); // built on the red of the logo

        $this->actingAs($this->admin())->get(route('settings'))->assertOk()
            ->assertSee('Use the logo colours')->assertSee('ap-swatch', false);

        // The menu shows the school's logo, not the SIGES one.
        $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()
            ->assertSee('storage/'.$school->fresh()->logo_path, false)
            ->assertDontSee('logo-transparent.png', false);
    }

    public function test_restoring_default_colours(): void
    {
        $school = School::where('code', 'GSS')->firstOrFail();
        $this->actingAs($this->admin())->put(route('settings'), $this->settingsPayload($school, [
            'appearance' => ['mode' => 'default'],
        ]))->assertSessionHasNoErrors();

        $this->assertTrue(Theme::for($school->fresh())->isDefault());
    }
}
