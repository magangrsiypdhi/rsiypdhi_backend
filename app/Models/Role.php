<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Models\Concerns\HasUppercaseUuids;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'slug', 'description'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory, HasUppercaseUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => RoleName::class,
        ];
    }

    /**
     * Default the slug to the role name when it is not set.
     */
    protected static function booted(): void
    {
        static::saving(function (Role $role): void {
            if (blank($role->slug) && $role->name instanceof RoleName) {
                $role->slug = $role->name->value;
            }
        });
    }

    /**
     * Get the users assigned to this role.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles', 'role_id', 'user_id')
            ->using(UserRole::class)
            ->withTimestamps();
    }
}
