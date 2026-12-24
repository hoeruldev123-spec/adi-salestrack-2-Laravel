<?php

namespace App\Services\Sales;

use App\Enums\Role;
use App\Models\SalesTarget;
use App\Models\SalesTransaction;
use App\Models\User;
use App\Support\SqlDialect;
use Illuminate\Support\Collection;

class SalesTargetService
{
    /**
     * Target dan realisasi tiap Sales pada satu tahun, termasuk Sales yang
     * targetnya belum diisi.
     */
    public function listWithRealization(int $year): Collection
    {
        $targets = SalesTarget::query()->where('year', $year)->get()->keyBy('user_id');
        $realization = SalesTransaction::query()
            ->counted()
            ->whereBetween('transaction_date', ["{$year}-01-01", "{$year}-12-31"])
            ->selectRaw('user_id, SUM(total_amount) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        return User::query()
            ->with('role')
            ->whereHas('role', fn ($query) => $query->where('name', Role::SALES->value))
            ->where(fn ($query) => $query
                ->where('status', 'ACTIVE')
                ->orWhereIn('id', $targets->keys()->merge($realization->keys())))
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($targets, $realization, $year) {
                $target = $targets->get($user->id);
                $realized = (float) ($realization[$user->id] ?? 0);

                return [
                    'id' => $target?->id,
                    'user' => $user->avatarSummary(),
                    'year' => $year,
                    'target_amount' => $target ? (float) $target->target_amount : null,
                    'realization' => $realized,
                    'achievement' => $this->percentage($realized, $target ? (float) $target->target_amount : 0.0),
                ];
            });
    }

    /**
     * Ringkasan target dan realisasi untuk dashboard. Realisasi hanya dihitung
     * dari pasangan Sales dan tahun yang memiliki target, supaya persentasenya
     * sebanding. Null bila belum ada target pada periode tersebut.
     *
     * @param  array{0: int, 1: int}|null  $period
     */
    public function achievement(?array $period, ?int $userId = null): ?array
    {
        $targets = SalesTarget::query()
            ->when($period, fn ($query) => $query->whereBetween('year', $period))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get(['user_id', 'year', 'target_amount']);

        if ($targets->isEmpty()) {
            return null;
        }

        $month = SqlDialect::yearMonth('transaction_date');
        $realized = SalesTransaction::query()
            ->counted()
            ->whereIn('user_id', $targets->pluck('user_id')->unique())
            ->whereBetween('transaction_date', [$targets->min('year').'-01-01', $targets->max('year').'-12-31'])
            ->selectRaw("user_id, {$month} as period, SUM(total_amount) as total")
            ->groupBy('user_id', 'period')
            ->get()
            ->groupBy(fn ($row) => $row->user_id.'-'.substr((string) $row->period, 0, 4))
            ->map(fn (Collection $rows) => (float) $rows->sum('total'));

        $targetTotal = (float) $targets->sum('target_amount');
        $realizationTotal = $targets->sum(
            fn (SalesTarget $target) => $realized->get($target->user_id.'-'.$target->year, 0.0)
        );

        return [
            'target' => $targetTotal,
            'realization' => round((float) $realizationTotal, 2),
            'achievement' => $this->percentage((float) $realizationTotal, $targetTotal),
        ];
    }

    public function create(array $data, User $user): SalesTarget
    {
        return SalesTarget::create($data + ['created_by' => $user->id]);
    }

    public function update(SalesTarget $target, array $data): SalesTarget
    {
        $target->update($data);

        return $target;
    }

    /** Pencapaian = realisasi / target x 100%. */
    private function percentage(float $realization, float $target): ?float
    {
        return $target > 0 ? round($realization / $target * 100, 2) : null;
    }
}
