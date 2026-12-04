<?php

namespace App\Models;

use App\Enums\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin panel login: the owner, or a staff member with ticked areas.
 */
#[Fillable(['name', 'email', 'password', 'role', 'permissions', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => StaffRole::class,
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === StaffRole::Owner;
    }

    /**
     * Areas this user may use. The owner has all of them.
     *
     * @return list<string>
     */
    public function areas(): array
    {
        if ($this->isOwner()) {
            return [...StaffRole::AREAS, 'staff'];
        }

        return array_values(array_intersect(StaffRole::AREAS, (array) $this->permissions));
    }

    /**
     * Can this user use an area of the admin panel (orders, products, …)?
     */
    public function canUse(string $area): bool
    {
        return $this->is_active && in_array($area, $this->areas(), true);
    }

    public function homeRoute(): string
    {
        return StaffRole::homeRouteFor($this->isOwner(), $this->areas());
    }
}
