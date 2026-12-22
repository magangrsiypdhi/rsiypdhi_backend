<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsDataDiagnosaKeperawatan extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_DATA_DIAGNOSA_KEPERAWATAN';

    /**
     * The model has a composite primary key.
     *
     * @var string|null
     */
    protected $primaryKey = null;

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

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
            'dt_diagnosa' => 'datetime',
            'modidate' => 'datetime',
        ];
    }

    /**
     * Get the diagnosa relation.
     */
    public function diagnosa(): BelongsTo
    {
        return $this->belongsTo(RsDiagnosaKeperawatan::class, 'diagnosa_id', 'diagnosa_id');
    }
}
