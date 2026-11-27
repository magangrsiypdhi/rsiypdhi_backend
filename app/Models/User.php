<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable([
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
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = ['id', 'roles'];

    /**
     * Get the group assigned to the user.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id', 'group_id');
    }

    /**
     * Expose the group using the legacy role payload shape.
     *
     * @return array<int, array<string, string|null>>
     */
    public function getRolesAttribute(): array
    {
        if (! $this->group) {
            return [];
        }

        return [[
            'id' => $this->group->group_id,
            'name' => $this->group->group_name,
            'slug' => $this->group->group_id,
            'description' => $this->group->group_name,
            'created_at' => null,
            'updated_at' => null,
        ]];
    }

    /**
     * Get the password histories for the user.
     */
    public function passwordHistories(): HasMany
    {
        return $this->hasMany(RsHistoryPassword::class, 'user_id', 'user_id');
    }

    /**
     * Get the login histories for the user.
     */
    public function logLogins(): HasMany
    {
        return $this->hasMany(RsLogLogin::class, 'username', 'user_name');
    }

    /**
     * Get the doctor login histories for the user.
     */
    public function logLoginDokter(): HasMany
    {
        return $this->hasMany(RsLogLoginDokter::class, 'user_id', 'user_id');
    }

    /**
     * Backwards-compatible alias for the authentication logs.
     */
    public function authLogs(): HasMany
    {
        return $this->logLogins();
    }

    /**
     * Get the user's primary key under the legacy `id` name.
     */
    public function getIdAttribute(): string
    {
        return $this->user_id;
    }

    /**
     * Add the legacy `username` alias to the serialized attributes.
     *
     * @return array<string, mixed>
     */
    public function attributesToArray(): array
    {
        $attributes = parent::attributesToArray();
        $attributes['username'] = $attributes['user_name'] ?? null;

        return $attributes;
    }

    /**
     * Determine whether the account is locked.
     */
    public function isLocked(): bool
    {
        return in_array(strtolower((string) $this->lock_status), ['1', 'true', 'locked', 'y'], true);
    }

    /**
     * Generate the user primary key when it is not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->user_id)) {
                $user->user_id = strtoupper(Str::random(20));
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
            'last_login' => 'datetime',
            'password_date' => 'datetime',
            'modidate' => 'datetime',
        ];
    }
}
