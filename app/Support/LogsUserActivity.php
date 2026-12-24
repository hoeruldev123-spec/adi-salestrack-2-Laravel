<?php

namespace App\Support;

use App\Services\ActivityLogService;

/**
 * Mencatat tambah/ubah/hapus sebuah model ke riwayat aktivitas pengguna.
 * Hanya berlaku untuk perubahan oleh pengguna yang sedang login, jadi seeder
 * dan queue job tidak ikut tercatat. Model mengisi $activityModule.
 */
trait LogsUserActivity
{
    protected static function bootLogsUserActivity(): void
    {
        foreach (['created' => 'CREATE', 'updated' => 'UPDATE', 'deleted' => 'DELETE'] as $event => $action) {
            static::$event(fn (self $model) => app(ActivityLogService::class)->recordModel($model, $action));
        }
    }

    public function activityModule(): string
    {
        return $this->activityModule ?? class_basename($this);
    }

    public function activityLabel(): string
    {
        return (string) ($this->name ?? $this->title ?? $this->subject ?? '#'.$this->getKey());
    }
}
