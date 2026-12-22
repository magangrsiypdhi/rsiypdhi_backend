<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsAntriResep extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_ANTRI_RESEP';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'idantri';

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
            'modidate' => 'datetime',
            'cetak' => 'datetime',
            'proses' => 'datetime',
            'selesai' => 'datetime',
            'approved_time' => 'datetime',
            'distribusi' => 'date',
        ];
    }

    /**
     * Get the resep relation.
     */
    public function resep(): BelongsTo
    {
        return $this->belongsTo(RsResep::class, 'resep_id', 'resep_id');
    }

    /**
     * Get the pasien relation.
     */
    public function pasien(): BelongsTo
    {
        return $this->belongsTo(RsPasien::class, 'pasien_id', 'pasien_id');
    }
}
