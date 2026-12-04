<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One-time login code sent by SMS to a customer's mobile (only its hash is kept).
 */
#[Fillable(['phone', 'code_hash', 'attempts', 'expires_at', 'used_at'])]
class CustomerOtp extends Model
{
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
