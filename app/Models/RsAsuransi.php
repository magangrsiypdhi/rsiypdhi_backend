<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsAsuransi extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_ASURANSI';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'asuransi_id';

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
            'modidate' => 'datetime',
            'tgl_mulai_mou' => 'datetime',
            'tgl_akhir_mou' => 'datetime',
        ];
    }

    /**
     * Get the pasien relation.
     */
    public function pasien(): HasMany
    {
        return $this->hasMany(RsPasien::class, 'asuransi_id', 'asuransi_id');
    }

    /**
     * Get the kasir relation.
     */
    public function kasir(): HasMany
    {
        return $this->hasMany(RsKasir::class, 'asuransi_id', 'asuransi_id');
    }
}
