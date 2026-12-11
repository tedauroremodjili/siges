<?php

namespace Database\Seeders;

use App\Application\Assessment\GradeEntryService;
use App\Application\School\SchoolProvisioner;
use App\Application\Student\EnrollmentService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\EducationalLevel;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Assessment\Enums\AssessmentStatus;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Examination\Models\ExamRoom;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Finance\Models\FeeStructure;
use App\Domain\Finance\Models\FeeType;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Localization\Models\Announcement;
use App\Domain\School\Models\School;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Timetable\Models\Classroom;
use App\Domain\Timetable\Models\TimetableEntry;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Demo data. Accounts (password: Siges@2026):
 *  - superadmin@siges.test          Super Administrator
 *  - promoter@greenfield.test       Promoter (runs the school)
 *  - director@greenfield.test       Academic Director
 *  - accountant@greenfield.test     Accountant
 *  - teacher@greenfield.test        Teacher (Mathematics)
 *  - parent@greenfield.test         Parent
 *  - matricule of the parent's child (Grade 8), "Student" tab of the login page
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'Siges@2026';

    public function run(): void
    {
        Permission::sync();

        User::firstOrCreate(['email' => 'superadmin@siges.test'], [
            'name' => 'Platform Administrator', 'password' => self::PASSWORD, 'is_super_admin' => true, 'locale' => 'en',
        ]);

        if (School::where('code', 'GSS')->exists()) {
            return;
        }

        $school = app(SchoolProvisioner::class)->create([
            'name' => 'Greenfield Secondary School', 'code' => 'GSS', 'type' => 'secondary',
            'address' => '12 Avenue de l\'Indépendance', 'phone' => '+237 600 000 000', 'email' => 'contact@greenfield.test',
            'country' => 'Cameroon', 'city' => 'Yaoundé', 'founded_year' => 1998, 'default_locale' => 'en',
            'timezone' => 'Africa/Douala', 'currency' => 'XAF', 'grading_scale' => 20,
        ], ['name' => 'Demo Promoter', 'email' => 'promoter@greenfield.test', 'password' => self::PASSWORD]);

        $tenant = app(TenantContext::class);
        $tenant->set($school);
        $admin = User::where('email', 'promoter@greenfield.test')->first();
        Auth::setUser($admin);

        $role = fn (string $key) => Role::where('key', $key)->value('id');
        $mkUser = function (string $email, string $name, string $roleKey, string $locale = 'en') use ($school, $role) {
            $u = User::create(['school_id' => $school->id, 'name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'locale' => $locale]);
            $u->roles()->attach($role($roleKey));

            return $u;
        };
        $mkUser('director@greenfield.test', 'Academic Director', 'academic_director', 'fr');
        $mkUser('accountant@greenfield.test', 'School Accountant', 'accountant');
        $teacherUser = $mkUser('teacher@greenfield.test', 'Mathematics Teacher', 'teacher');
        $parentUser = $mkUser('parent@greenfield.test', 'Demo Parent', 'parent');

        // Academic structure -------------------------------------------------------------
        $year = AcademicYear::create(['name' => '2026-2027', 'starts_on' => '2026-09-07', 'ends_on' => '2027-06-30', 'status' => 'planned']);
        $year->activate();
        foreach ([['Term 1', '2026-09-07', '2026-12-18'], ['Term 2', '2027-01-04', '2027-03-26'], ['Term 3', '2027-04-12', '2027-06-30']] as $i => [$n, $s, $e]) {
            $year->periods()->create(['name' => $n, 'type' => 'term', 'position' => $i + 1, 'starts_on' => $s, 'ends_on' => $e]);
        }
        $year->events()->createMany([
            ['title' => 'School start', 'type' => 'school_start', 'starts_on' => '2026-09-07'],
            ['title' => 'Christmas holidays', 'type' => 'holiday', 'starts_on' => '2026-12-19', 'ends_on' => '2027-01-03'],
            ['title' => 'Term 1 examinations', 'type' => 'exam', 'starts_on' => '2026-12-07', 'ends_on' => '2026-12-11'],
        ]);
        $term1 = $year->periods()->first();

        $level = EducationalLevel::create(['name' => 'Middle School', 'position' => 1]);
        EducationalLevel::create(['name' => 'High School', 'position' => 2]);

        $subjectsData = [['Mathematics', 'MATH', 4], ['English', 'ENG', 3], ['French', 'FRE', 3], ['Physics', 'PHY', 2], ['History & Geography', 'HG', 2], ['Physical Education', 'PE', 1]];
        $subjects = collect($subjectsData)->map(fn ($s) => Subject::create(['name' => $s[0], 'code' => $s[1], 'coefficient' => $s[2], 'weekly_hours' => $s[2] + 1]));

        $faker = Faker::create('fr_FR');
        $staff = collect();
        foreach ($subjects as $i => $subject) {
            $member = StaffMember::create([
                'staff_number' => sprintf('GSS-T%03d', $i + 1), 'first_name' => $faker->firstName(), 'last_name' => $faker->lastName(),
                'position' => 'Teacher', 'is_teacher' => true, 'phone' => $faker->phoneNumber(), 'hired_on' => '2020-09-01',
                'user_id' => $i === 0 ? $teacherUser->id : null,
            ]);
            $member->subjects()->attach($subject->id);
            $staff->push($member);
        }

        $rooms = collect(['Room A', 'Room B', 'Room C'])->map(fn ($n) => Classroom::create(['name' => $n, 'capacity' => 40, 'exam_capacity' => 30]));
        // Extra rooms used for exams (a term has many papers and nobody sits more than twice in the same room).
        $examRooms = collect([['Room D', 40, 30], ['Library', 30, 24], ['Computer room', 24, 20], ['Science lab', 30, 24]])
            ->map(fn ($r) => Classroom::create(['name' => $r[0], 'capacity' => $r[1], 'exam_capacity' => $r[2]]));

        $enrollmentService = app(EnrollmentService::class);
        $feeTypes = [
            FeeType::create(['name' => 'Registration fee', 'code' => 'REG']),
            FeeType::create(['name' => 'Tuition', 'code' => 'TUI']),
            FeeType::create(['name' => 'Exam fee', 'code' => 'EXAM']),
        ];
        FeeStructure::create(['academic_year_id' => $year->id, 'fee_type_id' => $feeTypes[0]->id, 'amount' => 25000, 'due_on' => '2026-09-30']);
        FeeStructure::create(['academic_year_id' => $year->id, 'fee_type_id' => $feeTypes[1]->id, 'amount' => 150000, 'due_on' => '2027-01-31']);
        FeeStructure::create(['academic_year_id' => $year->id, 'fee_type_id' => $feeTypes[2]->id, 'amount' => 10000, 'due_on' => '2026-11-30']);

        // Classes from the specification example: 30 / 25 / 35 students.
        $classes = collect();
        $previous = null;
        foreach (array_reverse([['Grade 8', 30], ['Grade 9', 25], ['Grade 10', 35]]) as [$name, $size]) {
            $class = SchoolClass::create(['name' => $name, 'educational_level_id' => $level->id, 'capacity' => 40, 'next_class_id' => $previous?->id, 'main_teacher_id' => $staff->random()->id]);
            $previous = $class;
            $classes->prepend([$class, $size]);
        }

        foreach ($classes as [$class, $size]) {
            foreach ($subjects as $i => $subject) {
                ClassSubject::create(['academic_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $subject->id, 'coefficient' => $subject->coefficient, 'weekly_hours' => $subject->weekly_hours]);
                TeacherAssignment::create(['academic_year_id' => $year->id, 'staff_member_id' => $staff[$i]->id, 'class_id' => $class->id, 'subject_id' => $subject->id]);
            }
            for ($k = 0; $k < $size; $k++) {
                $gender = $faker->randomElement(['M', 'F']);
                $enrollmentService->register([
                    'first_name' => $faker->firstName($gender === 'M' ? 'male' : 'female'), 'last_name' => $faker->lastName(), 'gender' => $gender,
                    'birth_date' => $faker->dateTimeBetween('-16 years', '-12 years')->format('Y-m-d'), 'birth_place' => $faker->city(),
                    'phone' => $faker->phoneNumber(),
                ], ['full_name' => $faker->name(), 'relationship' => 'Parent', 'phone' => $faker->phoneNumber()], $year, $class);
            }
        }

        // Link the demo parent to the first student of Grade 8.
        $firstStudent = $classes[0][0]->activeEnrollments($year->id)->first()->student;
        $firstStudent->guardians()->first()?->update(['user_id' => $parentUser->id]);
        // ...and give that student a demo access (matricule + Siges@2026, no forced change).
        app(\App\Application\Student\StudentAccountService::class)->create($firstStudent);
        User::findOrFail($firstStudent->fresh()->user_id)->forceFill(['password' => self::PASSWORD, 'must_change_password' => false])->save();

        // Timetable for Grade 8 (Mon-Fri mornings)
        $slots = [['08:00', '09:00'], ['09:00', '10:00'], ['10:15', '11:15'], ['11:15', '12:15']];
        foreach ($classes as $ci => [$class]) {
            foreach (range(1, 5) as $day) {
                foreach ($slots as $si => [$s, $e]) {
                    $subjectIndex = ($day + $si + $ci * 2) % $subjects->count();
                    $teacher = $staff[$subjectIndex];
                    $busy = TimetableEntry::where('day_of_week', $day)->where('starts_at', $s)->where('staff_member_id', $teacher->id)->exists();
                    TimetableEntry::create([
                        'academic_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $subjects[$subjectIndex]->id,
                        'staff_member_id' => $busy ? null : $teacher->id, 'classroom_id' => $rooms[$ci]->id,
                        'day_of_week' => $day, 'starts_at' => $s, 'ends_at' => $e,
                    ]);
                }
            }
        }

        // Assessments with validated marks for Term 1.
        $grades = app(GradeEntryService::class);
        $categories = AssessmentCategory::orderBy('position')->get();
        foreach ($classes as [$class]) {
            foreach ($subjects->take(4) as $i => $subject) {
                foreach ($categories as $cat) {
                    $assessment = Assessment::create([
                        'academic_year_id' => $year->id, 'academic_period_id' => $term1->id, 'assessment_category_id' => $cat->id,
                        'class_id' => $class->id, 'subject_id' => $subject->id, 'staff_member_id' => $staff[$i]->id,
                        'title' => $cat->name.' — '.$subject->name, 'held_on' => '2026-10-15', 'max_mark' => $cat->code === 'HW' ? 10 : 20,
                        'coefficient' => 1, 'status' => AssessmentStatus::Draft,
                    ]);
                    $rows = [];
                    foreach ($grades->participants($assessment) as $e) {
                        $absent = $faker->boolean(4);
                        $rows[$e->student_id] = $absent
                            ? ['status' => $faker->randomElement(['absent_justified', 'absent_unjustified']), 'mark' => null]
                            : ['status' => 'present', 'mark' => (string) (round($faker->randomFloat(2, 0.25, 1) * $assessment->max_mark * 2) / 2)];
                    }
                    $grades->save($assessment, $rows, $admin);
                    $grades->transition($assessment->fresh(), AssessmentStatus::Submitted, $admin);
                    $grades->transition($assessment->fresh(), AssessmentStatus::Validated, $admin);
                }
            }
        }

        // Exam session ready to be allocated (3 rooms x 30 seats for 90 students).
        $exam = ExamSession::create([
            'academic_year_id' => $year->id, 'academic_period_id' => $term1->id, 'name' => 'Term 1 Mathematics Examination',
            'held_on' => '2026-12-08', 'starts_at' => '08:00', 'ends_at' => '10:00', 'allocation_method' => 'balanced', 'status' => 'draft',
        ]);
        $exam->classes()->sync($classes->map(fn ($c) => $c[0]->id));
        $exam->subjects()->sync([$subjects[0]->id]);
        foreach ($rooms as $i => $room) {
            ExamRoom::create(['exam_session_id' => $exam->id, 'classroom_id' => $room->id, 'capacity' => 30, 'supervisor_id' => $staff[$i + 1]->id]);
        }

        // A full exam day (Friday 11 December): one paper per subject, each with its own hours, in the extra rooms.
        // Each paper has its room plan; the students change room from one paper to the next.
        $allocator = app(\App\Application\Examination\ExamAllocationService::class);
        foreach ([[1, '08:00', '10:00'], [2, '10:30', '12:30'], [3, '14:00', '16:00']] as $k => [$subjectIndex, $start, $end]) {
            $paper = ExamSession::create([
                'academic_year_id' => $year->id, 'academic_period_id' => $term1->id, 'name' => 'Term 1 exams — '.$subjects[$subjectIndex]->name,
                'held_on' => '2026-12-11', 'starts_at' => $start, 'ends_at' => $end, 'allocation_method' => 'balanced', 'status' => 'draft',
            ]);
            $paper->classes()->sync($classes->map(fn ($c) => $c[0]->id));
            $paper->subjects()->sync([$subjects[$subjectIndex]->id]);
            foreach ($examRooms as $i => $room) {
                ExamRoom::create(['exam_session_id' => $paper->id, 'classroom_id' => $room->id, 'capacity' => $room->examCapacity(), 'supervisor_id' => $staff[($i + $k) % $staff->count()]->id]);
            }
            $allocator->allocate($paper->fresh(), 'balanced', 2026 + $k);
            // Plan validated: students and parents see their final rooms.
            $allocator->validate($paper->fresh());
        }

        Announcement::create([
            'title' => 'Welcome to the 2026-2027 school year', 'body' => "Classes start on 7 September 2026.\nTerm 1 examinations take place from 7 to 11 December.",
            'source_locale' => 'en', 'audience' => 'all', 'author_id' => $admin->id, 'published_at' => now(),
        ]);

        Auth::forgetUser();
        $tenant->set(null);
    }
}
