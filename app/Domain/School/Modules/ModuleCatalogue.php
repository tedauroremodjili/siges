<?php

namespace App\Domain\School\Modules;

/**
 * The platform's functional modules (config/siges.php: "permissions" groups + "modules" metadata).
 * Every permission belongs to exactly one module; a school only gets the permissions
 * of the modules enabled for it.
 */
final class ModuleCatalogue
{
    /** @var array<string,string>|null permission key => module key */
    private static ?array $index = null;

    private static ?array $indexSource = null;

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(config('siges.permissions', []));
    }

    public static function exists(string $module): bool
    {
        return array_key_exists($module, config('siges.permissions', []));
    }

    /** @return list<string> */
    public static function permissions(string $module): array
    {
        return config("siges.permissions.$module", []);
    }

    public static function moduleOf(string $permission): ?string
    {
        $source = config('siges.permissions', []);
        if (self::$index === null || self::$indexSource !== $source) {
            self::$index = [];
            foreach ($source as $module => $keys) {
                foreach ($keys as $key) {
                    self::$index[$key] = $module;
                }
            }
            self::$indexSource = $source;
        }

        return self::$index[$permission] ?? null;
    }

    public static function isCore(string $module): bool
    {
        return (bool) config("siges.modules.$module.core", false);
    }

    /** @return list<string> core modules */
    public static function core(): array
    {
        return array_values(array_filter(self::keys(), [self::class, 'isCore']));
    }

    /** @return list<string> direct requirements */
    public static function requires(string $module): array
    {
        return config("siges.modules.$module.requires", []);
    }

    /** @return list<string> modules that (directly or not) depend on $module */
    public static function dependents(string $module): array
    {
        $found = [];
        $queue = [$module];
        while ($queue) {
            $current = array_shift($queue);
            foreach (self::keys() as $candidate) {
                if (! in_array($candidate, $found, true) && in_array($current, self::requires($candidate), true)) {
                    $found[] = $candidate;
                    $queue[] = $candidate;
                }
            }
        }

        return $found;
    }

    /**
     * Turns a wish list of enabled modules into a consistent set:
     * core modules are added, and so is every requirement (transitively).
     *
     * @param  list<string>  $enabled
     * @return list<string>
     */
    public static function resolveEnabled(array $enabled): array
    {
        $result = array_values(array_unique(array_merge(self::core(), array_filter($enabled, [self::class, 'exists']))));
        for ($i = 0; $i < count($result); $i++) {
            foreach (self::requires($result[$i]) as $requirement) {
                if (! in_array($requirement, $result, true)) {
                    $result[] = $requirement;
                }
            }
        }

        // Keep catalogue order.
        return array_values(array_intersect(self::keys(), $result));
    }

    /**
     * Normalises a stored list of disabled modules: unknown and core modules are
     * ignored, and a module whose requirement is disabled is disabled too.
     *
     * @param  list<string>  $disabled
     * @return list<string>
     */
    public static function resolveDisabled(array $disabled): array
    {
        $result = [];
        foreach ($disabled as $module) {
            if (self::exists($module) && ! self::isCore($module)) {
                $result[] = $module;
                array_push($result, ...self::dependents($module));
            }
        }

        $result = array_filter(array_unique($result), fn ($module) => ! self::isCore($module));

        return array_values(array_intersect(self::keys(), $result));
    }
}
