<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Soft delete ("trash") that remembers WHICH ADMIN put the record in the trash.
 *
 * A trashed record is hidden everywhere (API, lists) until it is restored or deleted for good.
 * The trash page shows everything to a Super Admin, and to everybody else only what they trashed themselves.
 */
trait Trashable
{
    use SoftDeletes;

    /**
     * Put the record in the trash and remember who did it.
     */
    public function trashBy(?Admin $admin): void
    {
        $this->deleted_by = $admin?->id;
        $this->save();
        $this->delete();
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'deleted_by');
    }

    /**
     * Super Admin: all trashed records. Everybody else: only the ones they trashed.
     */
    public function scopeTrashVisibleTo(Builder $query, Admin $admin): Builder
    {
        return $admin->isSuper() ? $query : $query->where('deleted_by', $admin->id);
    }
}
