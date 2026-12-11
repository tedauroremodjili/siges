<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student Management & Staff Management contexts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // student portal account
            $table->string('matricule', 40);          // permanent matricule
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('gender', 1)->nullable(); // M / F
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 120)->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('administrative_notes')->nullable();
            $table->string('status', 20)->default('active'); // active, transferred, left, graduated, archived
            $table->timestamps();
            $table->unique(['school_id', 'matricule']);
            $table->index(['school_id', 'last_name']);
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // parent portal account
            $table->string('full_name', 160);
            $table->string('relationship', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('occupation', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('student_guardians', function (Blueprint $table) {
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->primary(['student_id', 'guardian_id']);
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->string('annual_matricule', 40);
            $table->date('enrolled_on');
            $table->string('status', 20)->default('active'); // active, transferred, left, completed
            $table->string('decision', 20)->nullable(); // promoted, repeated, transferred, left, graduated
            $table->decimal('annual_average', 6, 2)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'academic_year_id']);
            $table->unique(['school_id', 'annual_matricule']);
        });

        // Gap-free, concurrency-safe counters for matricules (row locked FOR UPDATE).
        Schema::create('student_matricule_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 60); // e.g. "permanent:2026" or "annual:2026-2027"
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'scope']);
        });

        Schema::create('student_disciplinary_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->date('noted_on');
            $table->text('note');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('staff_number', 40);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('position', 80); // teacher, secretary, accountant...
            $table->boolean('is_teacher')->default(false);
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->date('hired_on')->nullable();
            $table->string('status', 20)->default('active'); // active, on_leave, left
            $table->timestamps();
            $table->unique(['school_id', 'staff_number']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->foreign('main_teacher_id')->references('id')->on('staff_members')->nullOnDelete();
        });

        Schema::create('teacher_subjects', function (Blueprint $table) {
            $table->foreignId('staff_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['staff_member_id', 'subject_id']);
        });

        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['academic_year_id', 'class_id', 'subject_id']);
        });

        Schema::create('teacher_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = Monday ... 7 = Sunday
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_availabilities');
        Schema::dropIfExists('teacher_assignments');
        Schema::dropIfExists('teacher_subjects');
        Schema::table('classes', fn (Blueprint $t) => $t->dropForeign(['main_teacher_id']));
        Schema::dropIfExists('staff_members');
        Schema::dropIfExists('student_disciplinary_notes');
        Schema::dropIfExists('student_matricule_sequences');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
    }
};
