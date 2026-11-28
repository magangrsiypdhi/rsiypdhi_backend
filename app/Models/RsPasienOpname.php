<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RsPasienOpname extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_pasien_opname';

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
     * Get the patient for this inpatient visit.
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(RsPasien::class, 'pasien_id', 'pasien_id');
    }

    /**
     * Get the outpatient visit linked to this inpatient visit.
     */
    public function medis(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'medis_id', 'medis_id');
    }

    /**
     * Get the actions performed during this inpatient visit.
     */
    public function tindakan(): HasMany
    {
        return $this->hasMany(RsOpnameTindakan::class, 'opname_id', 'opname_id');
    }

    /**
     * Get the details recorded for this inpatient visit.
     */
    public function detail(): HasMany
    {
        return $this->hasMany(RsOpnameDetail::class, 'opname_id', 'opname_id');
    }

    /**
     * Generate the primary key when it is not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->opname_id)) {
                $model->opname_id = strtoupper(Str::random(25));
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
            'datetime_in' => 'datetime',
            'datetime_out' => 'datetime',
            'datetime_move' => 'datetime',
            'dt_condolence' => 'datetime',
            'tgl_rencana_pulang' => 'datetime',
            'tgl_verif_verifikator' => 'datetime',
            'datetime_boleh_pulang' => 'datetime',
            'update_tgl_pulang' => 'datetime',
            'modidate' => 'datetime',
            'total_perawatan' => 'decimal:2',
            'total_inacbg' => 'decimal:2',
        ];
    }
}
