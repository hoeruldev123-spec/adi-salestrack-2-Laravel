<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityLogService
{
    private const VERBS = [
        'CREATE' => 'Menambah',
        'UPDATE' => 'Mengubah',
        'DELETE' => 'Menghapus',
    ];

    public function record(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?User $user = null,
    ): void {
        $user ??= auth()->user();

        if (! $user instanceof User) {
            return;
        }

        UserActivityLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => mb_strimwidth($description, 0, 500, '...'),
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    /** Dipanggil trait LogsUserActivity. */
    public function recordModel(Model $model, string $action): void
    {
        $module = $model->activityModule();

        $this->record($action, $module, self::VERBS[$action].' '.mb_strtolower($module).': '.$model->activityLabel(), $model);
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        return UserActivityLog::query()
            ->with('user.role')
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($filters['module'] ?? null, fn ($query, $module) => $query->where('module', $module))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 20);
    }

    /** @return array<int, string> */
    public function modules(): array
    {
        return UserActivityLog::query()->distinct()->orderBy('module')->pluck('module')->all();
    }
}
