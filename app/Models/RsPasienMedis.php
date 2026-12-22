<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsPasienMedis extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_PASIEN_MEDIS';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'medis_id';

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
            'datetime_medis' => 'datetime',
            'modidate' => 'datetime',
            'tglrujukan' => 'datetime',
            'tgl_cetak_checklist' => 'datetime',
            'tgl_diperiksa_dokter' => 'datetime',
            'tgl_konfirmasi_kedatangan' => 'datetime',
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
     * Get the poliklinik relation.
     */
    public function poliklinik(): BelongsTo
    {
        return $this->belongsTo(RsPoliklinik::class, 'poli_id', 'poli_id');
    }

    /**
     * Get the tindakan relation.
     */
    public function tindakan(): HasMany
    {
        return $this->hasMany(RsMedisTindakan::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the detail relation.
     */
    public function detail(): HasMany
    {
        return $this->hasMany(RsMedisDetail::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the resep relation.
     */
    public function resep(): HasMany
    {
        return $this->hasMany(RsResep::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the triase relation.
     */
    public function triase(): HasMany
    {
        return $this->hasMany(RsTriase::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the vaksin relation.
     */
    public function vaksin(): HasMany
    {
        return $this->hasMany(RsVaksin::class, 'trx_id', 'medis_id');
    }

    /**
     * Get the periksa relation.
     */
    public function periksa(): HasMany
    {
        return $this->hasMany(RsPeriksa::class, 'trx_id', 'medis_id');
    }
}
