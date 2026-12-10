<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RsPasienMedis extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_pasien_medis';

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
     * Get the patient for this visit.
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(RsPasien::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the inpatient visit linked to this visit.
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(RsPasienOpname::class, 'opname_id', 'opname_id');
    }

    /**
     * Get the actions performed during this visit.
     */
    public function tindakan(): HasMany
    {
        return $this->hasMany(RsMedisTindakan::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the details recorded for this visit.
     */
    public function detail(): HasMany
    {
        return $this->hasMany(RsMedisDetail::class, 'medis_id', 'medis_id');
    }

    /**
     * Generate the primary key when it is not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->medis_id)) {
                $model->medis_id = strtoupper(Str::random(25));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'datetime_medis' => 'datetime',
            'tglrujukan' => 'datetime',
            'tgl_cetak_checklist' => 'datetime',
            'tgl_diperiksa_dokter' => 'datetime',
            'tgl_konfirmasi_kedatangan' => 'datetime',
            'waktu_cek_in' => 'datetime',
            'modidate' => 'datetime',
        ];
    }
}
