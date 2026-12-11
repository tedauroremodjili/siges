<?php

namespace App\Infrastructure\Database;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * PostgreSQL row-level security: a second, database-level barrier between schools.
 *
 * - install(): every table with a school_id column (except users and schools)
 *   gets a policy "school_id = current school OR bypass", applied to the
 *   unprivileged role siges_app (created if needed).
 * - apply(): when the application selects a school it switches the session to
 *   siges_app and sets the current school; with no school selected (platform
 *   pages, console, login) the bypass flag is on.
 *
 * The application's own scope (SchoolScope) stays the first barrier; this one
 * catches any query that forgets it (raw SQL, withoutGlobalScopes()…).
 * For protection against SQL injection as well, connect the application with
 * a non-superuser login that is a member of siges_app (see README).
 */
class RowLevelSecurity
{
    public const POLICY = 'siges_tenant_isolation';

    private const EXCLUDED = ['users', 'schools'];

    private ?bool $available = null;

    public function enabled(): bool
    {
        return (bool) config('siges.rls.enabled') && DB::connection()->getDriverName() === 'pgsql';
    }

    public function role(): string
    {
        return preg_replace('/[^a-z0-9_]/', '', strtolower((string) config('siges.rls.role', 'siges_app')));
    }

    /** @return list<string> */
    public function tenantTables(): array
    {
        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')->where('column_name', 'school_id')
            ->whereNotIn('table_name', self::EXCLUDED)
            ->orderBy('table_name')->pluck('table_name')->all();
    }

    /** Idempotent: run after every migration. @return int number of protected tables */
    public function install(): int
    {
        if (! $this->enabled()) {
            return 0;
        }
        $role = $this->role();
        DB::unprepared("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = '{$role}') THEN CREATE ROLE {$role} NOLOGIN; END IF; END \$\$;");
        $isSuperuser = (bool) DB::scalar('select rolsuper from pg_roles where rolname = current_user');
        if (! $isSuperuser) {
            DB::unprepared("GRANT {$role} TO CURRENT_USER");
        }
        DB::unprepared(implode(";\n", [
            "GRANT USAGE ON SCHEMA public TO {$role}",
            "GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$role}",
            "GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO {$role}",
            "ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$role}",
            "ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO {$role}",
        ]));

        $condition = "current_setting('siges.bypass', true) = 'on' OR school_id = NULLIF(current_setting('siges.school_id', true), '')::bigint";
        $tables = $this->tenantTables();
        foreach ($tables as $table) {
            DB::unprepared(implode(";\n", [
                "ALTER TABLE \"{$table}\" ENABLE ROW LEVEL SECURITY",
                'DROP POLICY IF EXISTS '.self::POLICY." ON \"{$table}\"",
                'CREATE POLICY '.self::POLICY." ON \"{$table}\" TO {$role} USING ({$condition}) WITH CHECK ({$condition})",
            ]));
        }
        $this->available = true;

        return count($tables);
    }

    public function uninstall(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }
        DB::unprepared('RESET ROLE');
        foreach ($this->tenantTables() as $table) {
            DB::unprepared('DROP POLICY IF EXISTS '.self::POLICY." ON \"{$table}\"; ALTER TABLE \"{$table}\" DISABLE ROW LEVEL SECURITY");
        }
    }

    /** Called whenever the current school changes. */
    public function apply(?int $schoolId): void
    {
        if (! $this->enabled() || ! $this->available()) {
            return;
        }
        try {
            DB::select("select set_config('siges.school_id', ?, false), set_config('siges.bypass', ?, false)",
                [$schoolId === null ? '' : (string) $schoolId, $schoolId === null ? 'on' : 'off']);
            DB::unprepared('SET ROLE '.$this->role());
        } catch (Throwable $e) {
            Log::error('Row-level security could not be applied', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /** The role exists and the policies are installed (checked once per process). */
    private function available(): bool
    {
        return $this->available ??= (bool) DB::scalar(
            'select exists (select 1 from pg_roles where rolname = ?) and exists (select 1 from pg_policies where policyname = ?)',
            [$this->role(), self::POLICY]
        );
    }
}
