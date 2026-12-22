<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsPasienOpname extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_PASIEN_OPNAME';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'opname_id';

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
            'datetime_in' => 'datetime',
            'datetime_out' => 'datetime',
            'datetime_move' => 'datetime',
            'dt_condolence' => 'datetime',
            'modidate' => 'datetime',
            'tgl_rencana_pulang' => 'datetime',
            'tgl_verif_verifikator' => 'datetime',
            'datetime_boleh_pulang' => 'datetime',
            'update_tgl_pulang' => 'datetime',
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
     * Get the dokterMasuk relation.
     */
    public function dokterMasuk(): BelongsTo
    {
        return $this->belongsTo(RsDokter::class, 'dr_in', 'dr_id');
    }

    /**
     * Get the dokterKeluar relation.
     */
    public function dokterKeluar(): BelongsTo
    {
        return $this->belongsTo(RsDokter::class, 'dr_out', 'dr_id');
    }

    /**
     * Get the tindakan relation.
     */
    public function tindakan(): HasMany
    {
        return $this->hasMany(RsOpnameTindakan::class, 'opname_id', 'opname_id');
    }

    /**
     * Get the detail relation.
     */
    public function detail(): HasMany
    {
        return $this->hasMany(RsOpnameDetail::class, 'opname_id', 'opname_id');
    }

    /**
     * Get the pesanKontrol relation.
     */
    public function pesanKontrol(): HasMany
    {
        return $this->hasMany(RsPesanKontrol::class, 'opname_id', 'opname_id');
    }
}
