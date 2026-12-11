<?php

namespace App\Application\School;

use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Assessment\Models\AssessmentWorkflow;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\School\Models\School;
use App\Domain\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates a school with its default roles, evaluation categories, workflow and administrator. */
class SchoolProvisioner
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function create(array $data, array $admin): School
    {
        return DB::transaction(function () use ($data, $admin) {
            $settings = config('siges.school_defaults');
            $settings['credit_system'] = ($data['type'] ?? null) === 'university';
            $school = School::create($data + ['settings' => $settings]);
            $this->provision($school);

            $user = User::create([
                'school_id' => $school->id,
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'locale' => $school->default_locale,
            ]);
            // The new school's roles are only visible inside its own tenant context
            // (enforced by the database row-level security as well).
            $previous = $this->tenant->school();
            $this->tenant->set($school);
            try {
                $user->roles()->attach($this->roleId($school, 'promoter'));
            } finally {
                $this->tenant->set($previous);
            }

            return $school;
        });
    }

    /** Idempotent: safe to run again on an existing school. */
    public function provision(School $school): void
    {
        Permission::sync();
        $previous = $this->tenant->school();
        $this->tenant->set($school);

        try {
            $allKeys = Permission::where('group', '!=', 'portal')->pluck('id', 'key');
            $portal = Permission::where('group', 'portal')->pluck('id', 'key');

            foreach (config('siges.roles') as $key => [$name, $perms]) {
                $role = Role::firstOrCreate(['school_id' => $school->id, 'key' => $key], ['name' => $name, 'is_system' => true]);
                if ($role->wasRecentlyCreated) {
                    $ids = $perms === ['*'] ? $allKeys->values() : $allKeys->merge($portal)->only($perms)->values();
                    $role->permissions()->sync($ids);
                }
            }

            if (AssessmentCategory::count() === 0) {
                $defaults = [['Homework', 'HW', 20], ['Assessment', 'AS', 30], ['Examination', 'EX', 50]];
                $workflow = AssessmentWorkflow::create([
                    'name' => 'Default workflow', 'lineage' => (string) Str::uuid(), 'version' => 1,
                ]);
                foreach ($defaults as $i => [$name, $code, $weight]) {
                    $cat = AssessmentCategory::create(['name' => $name, 'code' => $code, 'default_weight' => $weight, 'position' => $i + 1]);
                    $workflow->steps()->create(['assessment_category_id' => $cat->id, 'position' => $i + 1, 'weight' => $weight]);
                }
            }
        } finally {
            $this->tenant->set($previous);
        }
    }

    public function roleId(School $school, string $key): int
    {
        return Role::withoutGlobalScopes()->where('school_id', $school->id)->where('key', $key)->value('id');
    }
}
