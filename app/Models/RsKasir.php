<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsKasir extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_KASIR';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'kasir_id';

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
            'discount' => 'float',
            'bayar_tunai' => 'decimal:0',
            'bayar_kartu' => 'decimal:0',
            'entry_date' => 'datetime',
            'pay_date' => 'datetime',
            'kasir_hutang' => 'decimal:0',
            'modidate' => 'datetime',
        ];
    }

    /**
     * Get the pasien relation.
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(RsPasien::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the medis relation.
     */
    public function medis(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the opname relation.
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(RsPasienOpname::class, 'opname_id', 'opname_id');
    }

    /**
     * Get the asuransi relation.
     */
    public function asuransi(): BelongsTo
    {
        return $this->belongsTo(RsAsuransi::class, 'asuransi_id', 'asuransi_id');
    }
}
