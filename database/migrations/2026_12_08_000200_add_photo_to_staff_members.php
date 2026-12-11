<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional ID photo of a staff member (students already have one). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('staff_members', 'photo_path')) {
            Schema::table('staff_members', fn (Blueprint $t) => $t->string('photo_path')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('staff_members', 'photo_path')) {
            Schema::table('staff_members', fn (Blueprint $t) => $t->dropColumn('photo_path'));
        }
    }
};
