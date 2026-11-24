<?php

namespace App\Models;

use App\Models\Concerns\HasUppercaseUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RsLogLoginDokter extends Model
{
    use HasUppercaseUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_log_login_dokter';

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
     * Get the user (doctor) that logged in.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jam_login' => 'datetime',
            'jadwal_mulai' => 'datetime',
            'jadwal_selesai' => 'datetime',
            'modidate' => 'datetime',
        ];
    }
}
