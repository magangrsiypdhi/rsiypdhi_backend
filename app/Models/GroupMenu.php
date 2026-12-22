<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['group_id', 'menu_id', 'modiby', 'modidate'])]
class GroupMenu extends Pivot
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_GROUP_MENU';

    /**
     * The model has a composite primary key.
     *
     * @var string|null
     */
    protected $primaryKey = null;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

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
     * Get the group relation.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'group_id');
    }

    /**
     * Get the menu relation.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(RsMenu::class, 'menu_id', 'menu_id');
    }
}
