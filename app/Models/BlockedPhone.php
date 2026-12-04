<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mobile number that cannot place orders (fake or troublesome orders).
 */
#[Fillable(['phone', 'reason', 'user_id'])]
class BlockedPhone extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function isBlocked(string $phone): bool
    {
        return static::query()->where('phone', $phone)->exists();
    }
}
