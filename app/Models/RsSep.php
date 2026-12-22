<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsSep extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_SEP';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'no_sep';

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
            'tgl_sep' => 'datetime',
            'tgl_lahir' => 'date',
            'tgl_rujukan' => 'datetime',
            'modidate' => 'datetime',
        ];
    }

    /**
     * Get the medis relation.
     */
    public function medis(): BelongsTo
    {
        return $this->belongsTo(RsPasienMedis::class, 'trx_id', 'medis_id');
    }
}
