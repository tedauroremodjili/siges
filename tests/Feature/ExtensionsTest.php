<?php

namespace Tests\Feature;

use App\Application\Document\DocumentGenerator;
use App\Application\Grading\ClassResultsService;
use App\Application\Report\ReportCardService;
use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\TeachingUnit;
use App\Domain\Document\Models\GeneratedDocument;
use App\Domain\Notification\Contracts\SmsGateway;
use App\Domain\Notification\Models\NotificationDelivery;
use App\Domain\Report\Models\ReportCard;
use App\Domain\School\Models\School;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Infrastructure\Spreadsheet\XlsxReader;
use App\Infrastructure\Spreadsheet\XlsxWriter;
use App\Mail\DeliveryMail;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ExtensionsTest extends SeededTestCase
{
    // ---------------- Higher education (teaching units & ECTS credits) ----------------

    private function setUpCredits(): School
    {
        $school = $this->greenfield();
        $school->update(['settings' => array_merge($school->settings, ['credit_system' => true, 'ue_compensation' => true])]);
        $class = $this->cls('Grade 8');
        $marked = \App\Domain\Assessment\Models\Assessment::where('class_id', $class->id)->distinct()->pluck('subject_id');
        $subjects = ClassSubject::where('class_id', $class->id)->whereIn('subject_id', $marked)->orderBy('subject_id')->get();
        $ue1 = TeachingUnit::create(['academic_year_id' => $this->year()->id, 'class_id' => $class->id, 'code' => 'UE1', 'name' => 'Sciences', 'credits' => 6]);
        $ue2 = TeachingUnit::create(['academic_year_id' => $this->year()->id, 'class_id' => $class->id, 'code' => 'UE2', 'name' => 'Languages', 'credits' => 4, 'academic_period_id' => $this->term1()->id]);
        $subjects->take(2)->each->update(['teaching_unit_id' => $ue1->id]);
        $subjects->slice(2, 2)->each->update(['teaching_unit_id' => $ue2->id]);

        return $school->fresh();
    }

    public function test_results_carry_teaching_units_and_credits(): void
    {
        $school = $this->setUpCredits();
        $results = app(ClassResultsService::class)->compute($school, $this->cls('Grade 8'), $this->year(), $this->term1());

        $this->assertCount(2, $results['units']);
        foreach ($results['students'] as $row) {
            $this->assertSame(10.0, $row['credits_total']);
            $this->assertContains($row['credits_earned'], [0.0, 4.0, 6.0, 10.0]);
            foreach ($row['units'] as $unit) {
                $this->assertContains($unit['result'], ['validated', 'compensated', 'failed', 'incomplete']);
                $this->assertSame($unit['result'] === 'failed' || $unit['result'] === 'incomplete' ? 0.0 : $unit['credits'], $unit['credits_earned']);
            }
        }

        app(ReportCardService::class)->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $this->admin());
        $card = ReportCard::firstOrFail();
        $this->assertSame(10.0, $card->credits_total);
        $this->assertCount(2, $card->snapshot['units']);
        $this->actingAs($this->admin())->get(route('report-cards.pdf', $card))->assertOk();
        $this->get(route('results.index', ['class_id' => $this->cls('Grade 8')->id, 'period_id' => $this->term1()->id]))->assertOk()->assertSee('UE1');
    }

    public function test_teaching_units_are_managed_from_the_interface(): void
    {
        $school = $this->greenfield();
        $school->update(['settings' => array_merge($school->settings, ['credit_system' => true])]);
        $class = $this->cls('Grade 9');
        $this->actingAs($this->admin());

        $this->post(route('teaching-units.store'), ['class_id' => $class->id, 'code' => 'UE1', 'name' => 'Fundamentals', 'credits' => 30])->assertSessionHasNoErrors();
        $this->post(route('teaching-units.store'), ['class_id' => $class->id, 'code' => 'UE1', 'name' => 'Duplicate', 'credits' => 3])->assertSessionHasErrors('code');
        $unit = TeachingUnit::firstOrFail();
        $cs = ClassSubject::where('class_id', $class->id)->firstOrFail();
        $this->post(route('teaching-units.assign'), ['units' => [$cs->id => $unit->id]])->assertSessionHasNoErrors();
        $this->assertSame($unit->id, $cs->fresh()->teaching_unit_id);
        $this->get(route('teaching-units.index', ['class_id' => $class->id]))->assertOk()->assertSee('Fundamentals');

        // A unit of another class cannot be used.
        $other = TeachingUnit::create(['academic_year_id' => $this->year()->id, 'class_id' => $this->cls('Grade 10')->id, 'code' => 'X', 'name' => 'X', 'credits' => 1]);
        $this->post(route('teaching-units.assign'), ['units' => [$cs->id => $other->id]])->assertStatus(422);
    }

    public function test_universities_get_the_credit_system_by_default(): void
    {
        $school = app(\App\Application\School\SchoolProvisioner::class)->create(
            ['name' => 'Université Test', 'code' => 'UNI', 'type' => 'university', 'default_locale' => 'fr', 'timezone' => 'UTC', 'currency' => 'XAF', 'grading_scale' => 20],
            ['name' => 'Admin', 'email' => 'uni@test.local', 'password' => 'Password123'],
        );
        $this->assertTrue((bool) $school->setting('credit_system'));
    }

    // ---------------- E-mail / SMS notifications ----------------

    private function publishCardOfParentChild(): void
    {
        $school = $this->greenfield();
        $student = $this->user('parent@greenfield.test')->guardian->students()->firstOrFail();
        $service = app(ReportCardService::class);
        $service->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $this->admin());
        $card = ReportCard::where('student_id', $student->id)->firstOrFail();
        foreach (['submitted', 'validated', 'approved', 'published'] as $to) {
            $service->transition($card->fresh(), $to, $this->admin());
        }
    }

    public function test_publication_is_sent_by_email_and_sms_in_the_recipient_language(): void
    {
        Mail::fake();
        $school = $this->greenfield();
        $school->update(['settings' => array_merge($school->settings, ['notify_sms' => true])]);
        $this->user('parent@greenfield.test')->update(['locale' => 'fr']);

        $this->publishCardOfParentChild();

        $mail = NotificationDelivery::where('event', 'report_card.published')->where('channel', 'mail')->firstOrFail();
        $sms = NotificationDelivery::where('event', 'report_card.published')->where('channel', 'sms')->firstOrFail();
        $this->assertSame('sent', $mail->status);
        $this->assertSame('sent', $sms->status);
        $this->assertSame('parent@greenfield.test', $mail->recipient);
        $this->assertStringContainsString('Un bulletin a été publié', $sms->body);
        $this->assertNotEmpty($sms->provider_reference);
        Mail::assertSent(DeliveryMail::class, fn ($m) => $m->hasTo('parent@greenfield.test'));
        $this->assertSame(['pending', 'sending', 'sent'], $sms->statusHistory()->reorder('id')->pluck('to_status')->prepend('pending')->all());
    }

    public function test_user_can_opt_out_and_school_can_disable_a_channel(): void
    {
        Mail::fake();
        $this->user('parent@greenfield.test')->update(['notification_channels' => []]);
        $this->publishCardOfParentChild();
        $this->assertSame(0, NotificationDelivery::where('event', 'report_card.published')->count());
        $this->assertSame(1, $this->user('parent@greenfield.test')->notifications()->count(), 'in-app is always on');
    }

    public function test_failing_gateway_is_retried_then_marked_failed_and_can_be_retried_by_hand(): void
    {
        Mail::fake();
        $this->app->bind(SmsGateway::class, fn () => new class implements SmsGateway
        {
            public function send(string $to, string $message): string
            {
                throw new \RuntimeException('Gateway unreachable');
            }
        });
        $school = $this->greenfield();
        $school->update(['settings' => array_merge($school->settings, ['notify_sms' => true, 'notify_mail' => false])]);

        $this->publishCardOfParentChild();

        $sms = NotificationDelivery::where('event', 'report_card.published')->where('channel', 'sms')->firstOrFail();
        $this->assertSame('failed', $sms->status);
        $this->assertSame(3, $sms->attempts);
        $this->assertSame('Gateway unreachable', $sms->last_error);

        $this->actingAs($this->admin())->get(route('deliveries.index'))->assertOk()->assertSee('Gateway unreachable');
        $this->post(route('lifecycle.transition', ['notification_delivery', $sms->id]), ['to' => 'pending'])->assertRedirect();
        $this->assertSame('failed', $sms->fresh()->status, 'still unreachable: a new series of 3 attempts failed');
        $this->assertSame(3, $sms->fresh()->attempts);
    }

    // ---------------- Background PDF generation ----------------

    public function test_class_report_cards_are_generated_in_the_background_and_expire(): void
    {
        Storage::fake('local');
        $school = $this->greenfield();
        app(ReportCardService::class)->generate($school, $this->cls('Grade 8'), $this->year(), $this->term1(), $this->admin());

        $this->actingAs($this->admin())
            ->post(route('report-cards.class-pdf', ['class_id' => $this->cls('Grade 8')->id, 'period_id' => $this->term1()->id]))
            ->assertRedirect(route('generated-documents.index'));

        $doc = GeneratedDocument::firstOrFail();
        $this->assertSame('ready', $doc->status, (string) $doc->error);
        $this->assertSame(['queued', 'processing', 'ready'], $doc->statusHistory()->reorder('id')->pluck('to_status')->all());
        Storage::disk('local')->assertExists($doc->path);
        $this->assertSame(1, $this->admin()->notifications()->where('data', 'like', '%document_ready%')->count());

        $this->get(route('generated-documents.index'))->assertOk()->assertSee($doc->title);
        $this->get(route('generated-documents.download', $doc))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->user('director@greenfield.test'))->get(route('generated-documents.download', $doc))->assertNotFound();

        $doc->update(['expires_at' => now()->subMinute()]);
        $this->assertSame(1, app(DocumentGenerator::class)->purgeExpired());
        $this->assertSame('expired', $doc->fresh()->status);
        Storage::disk('local')->assertMissing($doc->path);
    }

    public function test_document_that_cannot_be_produced_fails_and_can_be_retried(): void
    {
        Storage::fake('local');
        $this->greenfield();
        $this->actingAs($this->admin());
        $doc = app(DocumentGenerator::class)->request('report_cards.class', [
            'class_id' => $this->cls('Grade 9')->id, 'academic_year_id' => $this->year()->id, 'academic_period_id' => $this->term1()->id,
        ], 'Nothing to print');

        $doc->refresh();
        $this->assertSame('failed', $doc->status);
        $this->assertNotEmpty($doc->error);
        $this->post(route('generated-documents.retry', $doc))->assertRedirect();
        $this->assertSame('failed', $doc->fresh()->status);
        $this->delete(route('generated-documents.destroy', $doc))->assertRedirect();
        $this->assertSame(0, GeneratedDocument::count());
    }

    // ---------------- Excel ----------------

    public function test_students_export_as_excel_and_csv(): void
    {
        $this->actingAs($this->admin());
        $xlsx = $this->get(route('students.export'));
        $xlsx->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $xlsx->getContent());
        $rows = XlsxReader::rows($path);
        @unlink($path);
        $this->assertSame('matricule', $rows[0][0]);
        $this->assertCount(91, $rows);

        $this->get(route('students.export', ['format' => 'csv']))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->get(route('students.import.template'))->assertOk();
    }

    public function test_students_import_from_excel_reads_excel_dates(): void
    {
        $this->actingAs($this->admin());
        $bytes = XlsxWriter::build('Students', \App\Application\Import\StudentImportService::COLUMNS, [
            ['Amina', 'BELLO', 'F', 40980, 'Garoua', 'Grade 9', '699112233', '', 'Moussa BELLO', '677445566'],
            ['', 'NONAME', 'M', '', '', 'Unknown class', '', '', '', ''],
        ]);
        $file = UploadedFile::fake()->createWithContent('students.xlsx', $bytes);

        $this->post(route('students.import.analyse'), ['file' => $file])->assertOk()->assertSee('BELLO');
        $rows = session('student_import');
        $this->assertSame('2012-03-12', $rows[0]['data']['birth_date']);
        $this->assertSame([], $rows[0]['errors']);
        $this->assertNotEmpty($rows[1]['errors']);

        $this->post(route('students.import.confirm'), ['academic_year_id' => $this->year()->id])->assertRedirect();
        $this->assertSame(1, \App\Domain\Student\Models\Student::where('last_name', 'BELLO')->count());
    }

    // ---------------- PostgreSQL row-level security ----------------

    public function test_database_refuses_rows_of_another_school_even_without_the_application_scope(): void
    {
        $greenfield = $this->greenfield();
        [$other] = $this->createSchool('OTH');

        app(TenantContext::class)->set(null); // platform context: bypass
        $this->assertSame(90, DB::table('students')->count());

        app(TenantContext::class)->set($other);
        $this->assertSame(0, DB::table('students')->count(), 'raw SQL sees nothing of Greenfield');
        $this->assertSame(0, \App\Domain\Student\Models\Student::withoutGlobalScopes()->count());

        app(TenantContext::class)->set($greenfield);
        $this->assertSame(90, DB::table('students')->count());

        app(TenantContext::class)->set($other);
        $this->expectException(QueryException::class);
        DB::table('subjects')->insert(['school_id' => $greenfield->id, 'name' => 'Intrusion', 'code' => 'HACK', 'created_at' => now(), 'updated_at' => now()]);
    }
}
