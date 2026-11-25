<?php

namespace App\Models;

use App\Models\Concerns\HasUppercaseUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsPasien extends Model
{
    use HasUppercaseUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_pasien';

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
     * Get the medical records for the patient.
     */
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(RsMedicalRecord::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the outpatient visits for the patient.
     */
    public function medis(): HasMany
    {
        return $this->hasMany(RsPasienMedis::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the inpatient visits for the patient.
     */
    public function opnames(): HasMany
    {
        return $this->hasMany(RsPasienOpname::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the latest outpatient visit.
     */
    public function medisTerakhir(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'medis_id_akhir_ralan', 'medis_id');
    }

    /**
     * Get the latest inpatient visit.
     */
    public function opnameTerakhir(): BelongsTo
    {
        return $this->belongsTo(RsPasienOpname::class, 'opname_id_akhir_ranap', 'opname_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
            'tgl_daftar' => 'datetime',
            'tgl_kematian' => 'datetime',
            'tgl_akhir_ralan' => 'datetime',
            'tgl_akhir_ranap' => 'datetime',
            'tgl_non_aktif' => 'datetime',
            'berat' => 'decimal:2',
            'tinggi' => 'decimal:2',
        ];
    }
}
