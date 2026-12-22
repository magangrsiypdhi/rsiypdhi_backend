<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsMasterItem extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_MASTER_ITEM';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'item_code';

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
            'item_price' => 'decimal:0',
            'ppn' => 'float',
            'discount' => 'float',
            'discount_start' => 'datetime',
            'discount_end' => 'datetime',
            'qty_stock' => 'float',
            'tingkat_stock' => 'float',
            'minimum_stock' => 'float',
            'modidate' => 'datetime',
            'price_buy' => 'decimal:0',
            'emergency_stock' => 'float',
        ];
    }

    /**
     * Get the resepDetail relation.
     */
    public function resepDetail(): HasMany
    {
        return $this->hasMany(RsResepDetail::class, 'item_code', 'item_code');
    }
}
