<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsPasien extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_PASIEN';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'pasien_id';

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
            'tgl_lahir' => 'datetime',
            'berat' => 'float',
            'tinggi' => 'float',
            'tgl_daftar' => 'datetime',
            'modidate' => 'datetime',
            'tgl_kematian' => 'datetime',
            'tgl_akhir_ralan' => 'datetime',
            'tgl_akhir_ranap' => 'datetime',
            'tgl_non_aktif' => 'datetime',
        ];
    }

    /**
     * Get the medicalRecords relation.
     */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(RsMedicalRecord::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the medis relation.
     */
    public function medis(): HasMany
    {
        return $this->hasMany(RsPasienMedis::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the opnames relation.
     */
    public function opnames(): HasMany
    {
        return $this->hasMany(RsPasienOpname::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the resep relation.
     */
    public function resep(): HasMany
    {
        return $this->hasMany(RsResep::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the kasir relation.
     */
    public function kasir(): HasMany
    {
        return $this->hasMany(RsKasir::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the asuransi relation.
     */
    public function asuransi(): BelongsTo
    {
        return $this->belongsTo(RsAsuransi::class, 'asuransi_id', 'asuransi_id');
    }

    /**
     * Get the medisTerakhir relation.
     */
    public function medisTerakhir(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'medis_id_akhir_ralan', 'medis_id');
    }

    /**
     * Get the opnameTerakhir relation.
     */
    public function opnameTerakhir(): BelongsTo
    {
        return $this->belongsTo(RsPasienOpname::class, 'opname_id_akhir_ranap', 'opname_id');
    }
}
