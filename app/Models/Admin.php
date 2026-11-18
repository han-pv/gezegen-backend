<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    /** @var array<string, array<int, string>>|null  permissions of this admin, loaded once per object */
    private ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isSuper(): bool
    {
        return (bool) $this->role?->is_super;
    }

    /**
     * Can this admin do $action in $section? Example: hasPermission('bookings', 'update').
     * A disabled admin or an admin without a role can do nothing. A Super Admin can do everything.
     */
    public function hasPermission(string $section, string $action): bool
    {
        if (! $this->is_active || $this->role === null) {
            return false;
        }

        if ($this->role->is_super) {
            return true;
        }

        $this->permissionCache ??= $this->role->permissionMap();

        return in_array($action, $this->permissionCache[$section] ?? [], true);
    }

    /**
     * Is this the only active Super Admin left? Such an admin must not be deleted, disabled or demoted.
     */
    public function isLastActiveSuper(): bool
    {
        if (! $this->is_active || ! $this->isSuper()) {
            return false;
        }

        return ! self::query()
            ->where('id', '!=', $this->id)
            ->where('is_active', true)
            ->whereHas('role', fn ($role) => $role->where('is_super', true))
            ->exists();
    }
}
