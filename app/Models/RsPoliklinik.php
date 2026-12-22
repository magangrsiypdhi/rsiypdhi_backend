<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RsPoliklinik extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs.RS_POLIKLINIK';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'poli_id';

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
        ];
    }

    /**
     * Get the dokter relation.
     */
    public function dokter(): HasMany
    {
        return $this->hasMany(RsDokter::class, 'poli_id', 'poli_id');
    }

    /**
     * Get the users relation.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'default_poli', 'poli_id');
    }

    /**
     * Get the pesanKontrol relation.
     */
    public function pesanKontrol(): HasMany
    {
        return $this->hasMany(RsPesanKontrol::class, 'poli_id', 'poli_id');
    }
}
