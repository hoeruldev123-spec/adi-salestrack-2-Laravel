<?php

namespace App\Services\Opportunity;

use App\Models\Activity;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityService
{
    public function paginate(Opportunity $opportunity, array $filters): LengthAwarePaginator
    {
        return $opportunity->activities()
            ->with('user')
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['activity_type'] ?? null, fn ($query, $type) => $query->where('activity_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('activity_date')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Daftar activity lintas opportunity (halaman Activity).
     * SALES hanya melihat activity miliknya atau yang ada di opportunity miliknya.
     */
    public function paginateAll(array $filters, User $authUser): LengthAwarePaginator
    {
        $canViewAll = in_array($authUser->role?->name, ['ADMIN', 'SALES_MANAGER', 'MANAGEMENT'], true);

        return $this->filteredQuery($filters, $authUser, $canViewAll)
            ->with(['user', 'opportunity.company'])
            ->orderByRaw('activity_date IS NULL')
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(min((int) ($filters['per_page'] ?? 15), 100));
    }

    /**
     * Ringkasan jumlah activity untuk kartu di halaman Activity.
     */
    public function summary(array $filters, User $authUser): array
    {
        $canViewAll = in_array($authUser->role?->name, ['ADMIN', 'SALES_MANAGER', 'MANAGEMENT'], true);
        $base = fn () => $this->filteredQuery(array_diff_key($filters, ['status' => 1, 'period' => 1]), $authUser, $canViewAll);

        return [
            'total' => $base()->count(),
            'open' => $base()->where('status', 'OPEN')->count(),
            'overdue' => $base()->where('status', 'OPEN')->where('activity_date', '<', now()->startOfDay())->count(),
            'done' => $base()->where('status', 'DONE')->count(),
        ];
    }

    private function filteredQuery(array $filters, User $authUser, bool $canViewAll)
    {
        return Activity::query()
            ->when(! $canViewAll, function ($query) use ($authUser) {
                $query->where(function ($q) use ($authUser) {
                    $q->where('user_id', $authUser->id)
                        ->orWhereHas('opportunity', fn ($o) => $o->where('user_id', $authUser->id));
                });
            })
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['user_id'] ?? ($filters['sales_id'] ?? null), fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filters['opportunity_id'] ?? null, fn ($query, $id) => $query->where('opportunity_id', $id))
            ->when($filters['date_from'] ?? null, fn ($query, $d) => $query->whereDate('activity_date', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($query, $d) => $query->whereDate('activity_date', '<=', $d))
            ->when($filters['period'] ?? null, function ($query, $period) {
                $today = now()->startOfDay();
                match ($period) {
                    'overdue' => $query->where('status', 'OPEN')->where('activity_date', '<', $today),
                    'today' => $query->whereDate('activity_date', $today->toDateString()),
                    'upcoming' => $query->where('status', 'OPEN')->where('activity_date', '>=', $today),
                    default => null,
                };
            })
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('opportunity', fn ($o) => $o->where('title', 'like', "%{$search}%")
                            ->orWhere('project_name', 'like', "%{$search}%"));
                });
            });
    }

    public function create(Opportunity $opportunity, array $data, User $user): Activity
    {
        $data['opportunity_id'] = $opportunity->id;
        $data['user_id'] = $user->id;
        $data['activity_type'] = $data['activity_type'] ?? ($data['type'] ?? 'NOTE');
        $data['type'] = $data['type'] ?? $data['activity_type'];

        return Activity::create($data);
    }

    public function update(Activity $activity, array $data): Activity
    {
        if (isset($data['activity_type']) && ! isset($data['type'])) {
            $data['type'] = $data['activity_type'];
        }

        if (isset($data['type']) && ! isset($data['activity_type'])) {
            $data['activity_type'] = $data['type'];
        }

        $activity->update($data);

        return $activity->fresh('user');
    }

    public function destroy(Activity $activity): void
    {
        $activity->delete();
    }
}
