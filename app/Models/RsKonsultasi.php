<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsKonsultasi extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_KONSULTASI';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id';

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
            'tanggal' => 'date',
            'createdate' => 'datetime',
            'modidate' => 'datetime',
            'verified_date' => 'datetime',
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
     * Get the dokter relation.
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(RsDokter::class, 'to_drid', 'dr_id');
    }
}
