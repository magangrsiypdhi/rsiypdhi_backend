<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsResepDetail extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_RESEP_DETAIL';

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
            'jumlah' => 'float',
            'item_price' => 'decimal:0',
            'discount' => 'float',
            'ppn' => 'decimal:0',
            'total_price' => 'decimal:0',
            'modidate' => 'datetime',
            'tuslah' => 'decimal:0',
        ];
    }

    /**
     * Get the resep relation.
     */
    public function resep(): BelongsTo
    {
        return $this->belongsTo(RsResep::class, 'resep_id', 'resep_id');
    }

    /**
     * Get the item relation.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(RsMasterItem::class, 'item_code', 'item_code');
    }
}
