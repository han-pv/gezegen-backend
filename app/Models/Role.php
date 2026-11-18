<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected function casts(): array
    {
        return [
            'is_super' => 'boolean',
        ];
    }

    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class);
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    /**
     * ['bookings' => ['view', 'update'], 'cities' => ['view']]
     */
    public function permissionMap(): array
    {
        $map = [];

        foreach ($this->permissions as $permission) {
            $map[$permission->section][] = $permission->action;
        }

        return $map;
    }
}
