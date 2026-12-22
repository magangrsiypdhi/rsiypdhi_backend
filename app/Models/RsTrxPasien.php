<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RsTrxPasien extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_TRX_PASIEN';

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
            'trx_amount' => 'decimal:0',
            'dt_trx' => 'datetime',
            'entry_date' => 'datetime',
            'modidate' => 'datetime',
            'trx_non_ppn' => 'decimal:0',
        ];
    }
}
