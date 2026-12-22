<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsTindakan extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_TINDAKAN';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'tindakan_id';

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
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:0',
            'tarif_poli1_dru' => 'decimal:0',
            'tarif_poli1_drs' => 'decimal:0',
            'tarif_poli2_dru' => 'decimal:0',
            'tarif_poli2_drs' => 'decimal:0',
            'modidate' => 'datetime',
        ];
    }

    /**
     * Get the medisTindakan relation.
     */
    public function medisTindakan(): HasMany
    {
        return $this->hasMany(RsMedisTindakan::class, 'tindakan_id', 'tindakan_id');
    }

    /**
     * Get the opnameTindakan relation.
     */
    public function opnameTindakan(): HasMany
    {
        return $this->hasMany(RsOpnameTindakan::class, 'tindakan_id', 'tindakan_id');
    }
}
