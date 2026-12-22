<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsPesanKontrol extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_PESAN_KONTROL';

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
            'tgl' => 'datetime',
            'tgl_pulang' => 'datetime',
            'tgl_buat' => 'datetime',
            'deleted' => 'datetime',
        ];
    }

    /**
     * Get the opname relation.
     */
    public function opname(): BelongsTo
    {
        return $this->belongsTo(RsPasienOpname::class, 'opname_id', 'opname_id');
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
}
