<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_id', 'group_name', 'modiby', 'modidate'])]
class Group extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_group';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'group_id';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'modidate' => 'datetime',
        ];
    }

    /**
     * Get the users that belong to this group.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'group_id', 'group_id');
    }

    /**
     * Get the menus assigned to this group.
     */
    public function menus(): BelongsToMany
    {
        return $this->belongsToMany(RsMenu::class, 'rs_group_menu', 'group_id', 'menu_id')
            ->using(GroupMenu::class);
    }
}
