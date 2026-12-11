<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * School Management context: the tenant root. Every business row hangs off schools.id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('type', 30)->default('secondary'); // primary, secondary, high_school, university, mixed
            $table->string('logo_path')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('country', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->text('administrative_info')->nullable();
            $table->string('default_locale', 5)->default('en');
            $table->string('timezone', 64)->default('UTC');
            $table->string('currency', 8)->default('XAF');
            $table->decimal('grading_scale', 6, 2)->default(20);
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
