<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat setiap perubahan master (siapa, kapan, nilai lama dan baru).
 */
trait RecordsAudit
{
    public static function bootRecordsAudit(): void
    {
        static::created(fn (Model $model) => self::writeAudit($model, 'dibuat', null, $model->getAttributes()));

        static::updated(function (Model $model): void {
            $changes = collect($model->getChanges())->except('updated_at');

            if ($changes->isNotEmpty()) {
                self::writeAudit($model, 'diubah', collect($model->getOriginal())->only($changes->keys())->all(), $changes->all());
            }
        });

        static::deleted(fn (Model $model) => self::writeAudit($model, 'dihapus', $model->getOriginal(), null));
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    protected static function writeAudit(Model $model, string $action, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
