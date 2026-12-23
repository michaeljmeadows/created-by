<?php

declare(strict_types=1);

namespace michaeljmeadows\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait CreatedBy
{
    public static function bootCreatedBy(): void
    {
        static::creating(static function (Model $model): void {
            /** @var self $model */
            $model->created_by ??= auth()->id();
        });

        static::updating(static function (Model $model): void {
            /** @var self $model */
            if (! $model->isDirty('updated_by')) {
                $model->updated_by = auth()->id() ?? $model->updated_by;
            }
        });

        static::deleting(static function (Model $model): void {
            /** @var self $model */
            $model->deleted_by = auth()->id();
            $model->saveQuietly();
        });
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', User::class), 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', User::class), 'deleted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', User::class), 'updated_by');
    }
}
