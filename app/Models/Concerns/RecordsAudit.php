<?php

namespace App\Models\Concerns;

use App\Enums\AuditAction;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat setiap tambah, ubah, dan hapus data ke log audit (siapa, kapan, nilai lama dan baru).
 */
trait RecordsAudit
{
    public static function bootRecordsAudit(): void
    {
        static::created(fn (Model $model) => app(ActivityLogger::class)->recordModelChange($model, AuditAction::Create, null, $model->getAttributes()));

        static::updated(function (Model $model): void {
            $changes = collect($model->getChanges())->except(['updated_at', 'remember_token', 'active_device_token']);

            if ($changes->isNotEmpty()) {
                app(ActivityLogger::class)->recordModelChange($model, AuditAction::Update, collect($model->getOriginal())->only($changes->keys())->all(), $changes->all());
            }
        });

        static::deleted(fn (Model $model) => app(ActivityLogger::class)->recordModelChange($model, AuditAction::Delete, $model->getOriginal(), null));
    }
}
