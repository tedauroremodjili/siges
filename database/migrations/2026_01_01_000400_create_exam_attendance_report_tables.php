<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Examination, Attendance & Report Card contexts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->date('held_on');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('allocation_method', 20)->default('balanced'); // balanced, random, by_class, custom
            $table->unsignedBigInteger('allocation_seed')->nullable();
            $table->timestamp('allocated_at')->nullable();
            $table->foreignId('allocated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('draft'); // draft, allocated, validated, completed
            $table->timestamps();
        });

        Schema::create('exam_classes', function (Blueprint $table) {
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->primary(['exam_session_id', 'class_id']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->primary(['exam_session_id', 'subject_id']);
        });

        Schema::create('exam_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('capacity');
            $table->foreignId('supervisor_id')->nullable()->constrained('staff_members')->nullOnDelete();
            $table->text('supervision_report')->nullable();
            $table->timestamps();
            $table->unique(['exam_session_id', 'classroom_id']);
        });

        Schema::create('exam_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedSmallInteger('seat_number');
            $table->string('attendance_status', 24)->nullable(); // present, absent, late, authorized_absence
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_session_id', 'student_id']);
        });

        // Daily attendance
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->date('taken_on');
            $table->string('slot', 40)->default('day'); // day, morning, afternoon, or a lesson label
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['class_id', 'taken_on', 'slot']);
        });

        Schema::create('student_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20); // present, absent, late, excused
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['attendance_session_id', 'student_id']);
        });

        // Report cards — immutable once published; corrections create a new version.
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained()->nullOnDelete(); // null = annual
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('status', 20)->default('draft'); // draft, submitted, validated, approved, published, archived
            $table->decimal('general_average', 6, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->unsignedInteger('class_size')->nullable();
            $table->decimal('class_average', 6, 2)->nullable();
            $table->decimal('best_average', 6, 2)->nullable();
            $table->decimal('lowest_average', 6, 2)->nullable();
            $table->text('appreciation')->nullable();
            $table->string('decision', 60)->nullable();
            $table->json('snapshot'); // marks + rules used (frozen)
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['class_id', 'academic_period_id', 'is_current']);
        });

        Schema::create('report_card_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('subject_name', 120);
            $table->decimal('coefficient', 5, 2);
            $table->json('category_averages')->nullable();
            $table->decimal('average', 6, 2)->nullable();
            $table->decimal('weighted_points', 8, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('teacher_name', 160)->nullable();
            $table->string('appreciation')->nullable();
        });

        Schema::create('report_card_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_approvals');
        Schema::dropIfExists('report_card_details');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('student_attendance_records');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('exam_allocations');
        Schema::dropIfExists('exam_rooms');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exam_classes');
        Schema::dropIfExists('exam_sessions');
    }
};
