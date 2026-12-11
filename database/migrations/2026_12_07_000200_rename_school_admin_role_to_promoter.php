<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The school's administrator role becomes the promoter, who runs his own school.
 * Role names that a school has customised are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('key', 'school_admin')->update(['key' => 'promoter']);
        DB::table('roles')->where('key', 'promoter')->where('name', 'School Administrator')->update(['name' => 'Promoter']);
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'promoter')->where('name', 'Promoter')->update(['name' => 'School Administrator']);
        DB::table('roles')->where('key', 'promoter')->update(['key' => 'school_admin']);
    }
};
