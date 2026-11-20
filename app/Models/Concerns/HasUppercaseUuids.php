<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

trait HasUppercaseUuids
{
    use HasUuids;

    /**
     * Generate a new unique key for the model.
     *
     * SQL Server returns uniqueidentifier values in uppercase, so new IDs are
     * generated in uppercase as well to keep in-memory keys in sync with the
     * values hydrated from the database.
     *
     * @return string
     */
    public function newUniqueId()
    {
        return strtoupper((string) Str::uuid7());
    }
}
