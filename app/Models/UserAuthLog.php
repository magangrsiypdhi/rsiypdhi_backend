<?php

namespace App\Models;

use App\Models\Concerns\HasUppercaseUuids;
use Database\Factories\UserAuthLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ip_address', 'user_agent', 'logged_in_at'])]
class UserAuthLog extends Model
{
    /** @use HasFactory<UserAuthLogFactory> */
    use HasFactory, HasUppercaseUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
        ];
    }

    /**
     * Get the user that logged in.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
