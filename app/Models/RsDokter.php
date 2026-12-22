<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsDokter extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_DOKTER';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'dr_id';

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
            'exp_sip' => 'datetime',
            'exp_str' => 'datetime',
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
     * Get the jadwal relation.
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(RsDokterJadwal::class, 'dr_id', 'dr_id');
    }

    /**
     * Get the pasien relation.
     */
    public function pasien(): HasMany
    {
        return $this->hasMany(RsPasien::class, 'dr_id', 'dr_id');
    }
}
