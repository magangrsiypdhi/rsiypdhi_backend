<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AntrianPendaftaran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.ANTRIAN_PENDAFTARAN';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_antrian';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'int';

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
            'datetime_in' => 'datetime',
            'datetime_panggil' => 'datetime',
            'jam_panggil_poli' => 'datetime',
        ];
    }

    /**
     * Get the poliklinik relation.
     */
    public function poliklinik(): BelongsTo
    {
        return $this->belongsTo(RsPoliklinik::class, 'poli_id', 'poli_id');
    }

    /**
     * Get the dokter relation.
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(RsDokter::class, 'dr_id', 'dr_id');
    }

    /**
     * Get the medis relation.
     */
    public function medis(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'medis_id', 'medis_id');
    }
}
