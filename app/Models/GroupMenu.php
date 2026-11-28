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
    protected $table = 'rs_group_menu';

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
     * Get the group assigned to this menu.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'group_id');
    }

    /**
     * Get the menu assigned to this group.
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(RsMenu::class, 'menu_id', 'menu_id');
    }
}
