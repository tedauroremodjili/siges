<?php

namespace App\Domain\Identity\Models;

use Illuminate\Database\Eloquent\Model;

/** Global permission catalogue (synchronised from config/siges.php). */
class Permission extends Model
{
    protected $fillable = ['key', 'group'];

    public static function sync(): void
    {
        foreach (config('siges.permissions') as $group => $keys) {
            foreach ($keys as $key) {
                // The group is the permission's module: keep it in step with the catalogue.
                static::updateOrCreate(['key' => $key], ['group' => $group]);
            }
        }
    }
}
