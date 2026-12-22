<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsResep extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_RESEP';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'resep_id';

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
            'tgl_resep' => 'datetime',
            'modidate' => 'datetime',
            'resep_fee1' => 'decimal:0',
            'resep_fee2' => 'decimal:0',
            'resep_fee3' => 'decimal:0',
            'resep_fee4' => 'decimal:0',
            'resep_fee5' => 'decimal:0',
            'total_fee1' => 'decimal:0',
            'total_fee2' => 'decimal:0',
            'total_fee3' => 'decimal:0',
            'total_fee4' => 'decimal:0',
            'total_fee5' => 'decimal:0',
            'resep_fee6' => 'decimal:0',
            'resep_fee7' => 'decimal:0',
            'resep_fee8' => 'decimal:0',
            'resep_fee9' => 'decimal:0',
            'resep_fee10' => 'decimal:0',
            'total_fee6' => 'decimal:0',
            'total_fee7' => 'decimal:0',
            'total_fee8' => 'decimal:0',
            'total_fee9' => 'decimal:0',
            'total_fee10' => 'decimal:0',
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
     * Get the dokter relation.
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(RsDokter::class, 'dr_id', 'dr_id');
    }

    /**
     * Get the detail relation.
     */
    public function detail(): HasMany
    {
        return $this->hasMany(RsResepDetail::class, 'resep_id', 'resep_id');
    }
}
