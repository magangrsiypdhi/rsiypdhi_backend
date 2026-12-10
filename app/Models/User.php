<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'user_id',
    'group_id',
    'user_name',
    'password',
    'login_status',
    'last_login',
    'lock_status',
    'change_password',
    'password_date',
    'user_rule',
    'modiby',
    'modidate',
    'default_poli',
    'default_bangsal',
    'dr_id',
    'perawat_id',
    'md5',
    'nik_karyawan',
    'user_asli',
    'menu_user',
])]
#[Hidden(['password', 'md5', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rs_user';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'user_id';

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
     * The remember token column is not part of the RSIPDHI schema.
     *
     * @var string|null
     */
    protected $rememberTokenName = null;

    /**
     * Get the group assigned to the user.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'group_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_login' => 'datetime',
            'password_date' => 'datetime',
            'modidate' => 'datetime',
        ];
    }
}
