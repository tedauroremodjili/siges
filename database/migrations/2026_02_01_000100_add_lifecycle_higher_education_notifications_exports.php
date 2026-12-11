<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - status_histories: lifecycle of every entity with a status (who, when, from → to, why)
 * - academic_periods.status: open / closed lifecycle (is_closed kept in sync)
 * - teaching_units: higher-education extension (UE with ECTS credits)
 * - notification channels: e-mail / SMS deliveries with retries
 * - generated_documents: PDFs generated in the background
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::table('academic_periods', function (Blueprint $table) {
            $table->string('status', 20)->default('open'); // open, closed
        });
        DB::table('academic_periods')->where('is_closed', true)->update(['status' => 'closed']);

        Schema::create('teaching_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('academic_period_id')->nullable()->constrained()->nullOnDelete(); // semester
            $table->string('code', 20);
            $table->string('name', 150);
            $table->decimal('credits', 5, 2);
            $table->decimal('pass_mark', 6, 2)->nullable(); // null = school pass mark
            $table->decimal('eliminatory_mark', 6, 2)->nullable(); // a subject below this blocks the UE
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestamps();
            $table->unique(['academic_year_id', 'class_id', 'code']);
        });

        Schema::table('class_subjects', function (Blueprint $table) {
            $table->foreignId('teaching_unit_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('report_cards', function (Blueprint $table) {
            $table->decimal('credits_earned', 6, 2)->nullable();
            $table->decimal('credits_total', 6, 2)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 40)->nullable();
            $table->json('notification_channels')->nullable(); // null = school defaults
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('channel', 10); // mail, sms
            $table->string('event', 60)->nullable();
            $table->string('recipient', 190);
            $table->string('recipient_name', 190)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject', 200)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending'); // pending, sending, sent, failed, cancelled
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->string('provider_reference', 120)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });

        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 60);
            $table->string('title', 200);
            $table->json('parameters');
            $table->string('locale', 5)->default('en');
            $table->string('status', 20)->default('queued'); // queued, processing, ready, failed, expired
            $table->string('path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
        Schema::dropIfExists('notification_deliveries');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['phone', 'notification_channels']));
        Schema::table('report_cards', fn (Blueprint $t) => $t->dropColumn(['credits_earned', 'credits_total']));
        Schema::table('class_subjects', fn (Blueprint $t) => $t->dropConstrainedForeignId('teaching_unit_id'));
        Schema::dropIfExists('teaching_units');
        Schema::table('academic_periods', fn (Blueprint $t) => $t->dropColumn('status'));
        Schema::dropIfExists('status_histories');
    }
};
