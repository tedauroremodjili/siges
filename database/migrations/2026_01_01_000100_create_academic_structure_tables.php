<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic Structure & Planning contexts: years, periods, calendar, levels, classes, subjects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('planned'); // planned, active, closed
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });
        // Only one active academic year per school.
        DB::statement("CREATE UNIQUE INDEX academic_years_one_active ON academic_years (school_id) WHERE status = 'active'");

        Schema::create('academic_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('type', 20)->default('term'); // term, semester, custom
            $table->unsignedSmallInteger('position')->default(1);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('school_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 30); // school_start, holiday, public_holiday, assessment, exam, report_publication, period_closing, other
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();
        });

        Schema::create('educational_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('educational_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('code', 20)->nullable();
            $table->unsignedSmallInteger('capacity')->default(40);
            $table->unsignedBigInteger('main_teacher_id')->nullable(); // FK added in staff migration
            $table->foreignId('next_class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('educational_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('code', 20);
            $table->text('description')->nullable();
            $table->decimal('coefficient', 5, 2)->default(1);
            $table->unsignedSmallInteger('weekly_hours')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        // Subject coefficient can vary by class and academic year.
        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('coefficient', 5, 2)->default(1);
            $table->unsignedSmallInteger('weekly_hours')->default(0);
            $table->timestamps();
            $table->unique(['academic_year_id', 'class_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('educational_levels');
        Schema::dropIfExists('school_calendar_events');
        Schema::dropIfExists('academic_periods');
        Schema::dropIfExists('academic_years');
    }
};
