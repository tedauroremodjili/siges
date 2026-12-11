<?php

namespace App\Domain\Shared\Concerns;

/**
 * PostgreSQL bigint columns come back as strings on 32-bit PHP builds; cast every
 * fillable "*_id" attribute to int so identifier comparisons are reliable.
 */
trait CastsForeignKeys
{
    public function initializeCastsForeignKeys(): void
    {
        foreach ($this->getFillable() as $attribute) {
            if (str_ends_with($attribute, '_id') && ! array_key_exists($attribute, $this->casts)) {
                $this->casts[$attribute] = 'integer';
            }
        }
    }
}
