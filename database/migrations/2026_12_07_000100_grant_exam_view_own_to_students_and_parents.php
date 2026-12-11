<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New permission "exams.view_own" (module exams): a student, or a parent for their
 * children, sees their exam timetable with the room and seat of every paper.
 * New schools get it through the role templates (config/siges.php); this grants it
 * to the Student and Parent roles of the schools that already exist. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->updateOrInsert(['key' => 'exams.view_own'], ['group' => 'exams', 'updated_at' => $now] + (DB::table('permissions')->where('key', 'exams.view_own')->exists() ? [] : ['created_at' => $now]));
        $permissionId = DB::table('permissions')->where('key', 'exams.view_own')->value('id');

        $roleIds = DB::table('roles')->whereIn('key', ['student', 'parent'])->pluck('id');
        $already = DB::table('role_permissions')->where('permission_id', $permissionId)->pluck('role_id');

        $rows = $roleIds->diff($already)->map(fn ($roleId) => ['role_id' => $roleId, 'permission_id' => $permissionId])->values()->all();
        if ($rows) {
            DB::table('role_permissions')->insert($rows);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('key', 'exams.view_own')->value('id');
        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
