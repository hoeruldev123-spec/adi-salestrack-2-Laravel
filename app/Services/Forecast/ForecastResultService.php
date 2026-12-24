<?php

namespace App\Services\Forecast;

use App\Enums\ForecastType;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use App\Models\ForecastRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\ForecastSimulation;
use Illuminate\Support\Collection;

class ForecastResultService
{
    public function __construct(
        private readonly OpportunityForecastService $opportunities,
        private readonly MonteCarloService $monteCarlo,
    ) {}

    /**
     * Prediction result summary for the result page.
     *
     * @return array<string, mixed>|null
     */
    public function summary(ForecastRun $run): ?array
    {
        $result = $run->result()->first();

        if (! $result) {
            return null;
        }

        $report = $this->opportunities->probabilityReport($run);
        $opportunities = $this->opportunities->opportunities($run, $report);
        $totalValue = array_sum(array_column($opportunities, 'value'));
        $expectedOpportunityValue = array_sum(array_map(
            fn (array $opportunity) => (float) $opportunity['value'] * (float) $opportunity['probability'],
            $opportunities
        ));

        return [
            'id' => $result->id,
            'forecast_run_id' => $run->id,
            'forecast_name' => $run->forecast_name ?: $run->name,
            'forecast_period' => [
                'start' => $run->forecastStart()->toDateString(),
                'end' => $run->forecastEnd()->toDateString(),
            ],
            'historical_period' => $report['period'],
            'simulation_count' => (int) $run->simulation_count,
            'total_opportunities' => count($opportunities),
            'total_opportunity_value' => round((float) $totalValue, 2),
            'expected_opportunity_value' => round((float) $expectedOpportunityValue, 2),
            'minimum' => (float) $result->minimum,
            'maximum' => (float) $result->maximum,
            'mean' => (float) $result->mean,
            'median' => (float) $result->median,
            'p10' => (float) $result->p10,
            'p25' => (float) $result->p25,
            'p50' => (float) $result->p50,
            'p75' => (float) $result->p75,
            'p90' => (float) $result->p90,
            'p95' => (float) $result->p95,
            'target_probability' => $result->target_probability !== null
                ? (float) $result->target_probability
                : null,
            'expected_revenue' => (float) ($run->predicted_revenue ?? $result->mean),
            'best_case' => (float) ($run->best_case ?? $result->p90),
            'worst_case' => (float) ($run->worst_case ?? $result->p10),
            'most_likely' => (float) ($run->most_likely ?? $result->p50),
            'actual_revenue' => $run->actual_revenue !== null ? (float) $run->actual_revenue : null,
            'mape' => $run->mape !== null ? (float) $run->mape : null,
            'scenarios' => [
                'worst_case' => (float) ($run->worst_case ?? $result->p10),
                'most_likely' => (float) ($run->most_likely ?? $result->p50),
                'best_case' => (float) ($run->best_case ?? $result->p90),
                'expected_revenue' => (float) ($run->predicted_revenue ?? $result->mean),
            ],
            'warnings' => $run->warnings ?? $report['warnings'],
            'opportunities' => $opportunities,
        ];
    }

    /**
     * Daftar hasil prediksi yang boleh dilihat pengguna: Sales hanya yang sudah
     * dipublikasikan, Manager Sales semua simulasi yang selesai.
     */
    public function listFor(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->visibleTo($user)
            ->with(['result', 'publisher:id,name'])
            ->orderByRaw('published_at IS NULL')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findFor(User $user, int $id): ?ForecastRun
    {
        return $this->visibleTo($user)->with(['result', 'publisher:id,name'])->find($id);
    }

    private function visibleTo(User $user): Builder
    {
        return ForecastRun::query()
            ->where('status', 'COMPLETED')
            ->whereHas('result')
            ->when(! $user->hasRole(Role::SALES_MANAGER->value), fn ($query) => $query->published());
    }

    /**
     * Histogram and percentile lines for the simulation distribution.
     *
     * @return array<string, mixed>
     */
    public function distribution(ForecastRun $run): array
    {
        $simulations = $run->simulations()
            ->orderBy('simulation_number')
            ->pluck('total_revenue')
            ->map(fn ($value) => (float) $value)
            ->all();

        $bins = (int) config('salestrack.forecast.distribution_bins', 20);

        if (empty($simulations)) {
            $result = $run->result()->first();

            return [
                'forecast_run_id' => $run->id,
                'iteration_count' => 0,
                'histogram' => [],
                'bins' => [],
                'p10' => $result ? (float) $result->p10 : null,
                'p50' => $result ? (float) $result->p50 : null,
                'p90' => $result ? (float) $result->p90 : null,
                'mean' => $result ? (float) $result->mean : null,
                'minimum' => $result ? (float) $result->minimum : null,
                'maximum' => $result ? (float) $result->maximum : null,
                'series' => [],
            ];
        }

        $statistics = $this->monteCarlo->calculateStatistics($simulations);
        $histogram = $this->monteCarlo->histogram($simulations, $bins);

        return [
            'forecast_run_id' => $run->id,
            'iteration_count' => count($simulations),
            'histogram' => $histogram,
            'bins' => $histogram,
            'p10' => $statistics['p10'],
            'p25' => $statistics['p25'],
            'p50' => $statistics['p50'],
            'p75' => $statistics['p75'],
            'p90' => $statistics['p90'],
            'p95' => $statistics['p95'],
            'mean' => $statistics['mean'],
            'median' => $statistics['median'],
            'minimum' => $statistics['minimum'],
            'maximum' => $statistics['maximum'],
            'series' => array_slice($simulations, 0, 1000),
        ];
    }

    /**
     * Revenue contribution grouped by principal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function byPrincipal(ForecastRun $run): array
    {
        if ($this->isHistorical($run)) {
            return $this->historicalShares($run, 'principal');
        }

        return $this->groupBreakdown(
            $this->opportunities->opportunities($run),
            fn (array $opportunity) => [
                'key' => (string) ($opportunity['principal_id'] ?? 'UNASSIGNED'),
                'label' => $opportunity['principal_name'] ?: 'Unassigned',
                'amount' => (float) $opportunity['value'],
            ],
            'principal'
        );
    }

    /**
     * Revenue contribution grouped by product category.
     *
     * @return array<int, array<string, mixed>>
     */
    public function byCategory(ForecastRun $run): array
    {
        if ($this->isHistorical($run)) {
            return $this->historicalShares($run, 'category');
        }

        $opportunities = $this->opportunities->opportunities($run);
        $groups = $this->emptyCategoryGroups();

        foreach ($opportunities as $opportunity) {
            $probability = (float) $opportunity['probability'];

            foreach ($opportunity['categories'] as $category => $amount) {
                $key = in_array($category, ['LICENSE', 'HARDWARE', 'CLOUD', 'SERVICE'], true)
                    ? $category
                    : 'OTHER';

                if (! isset($groups[$key])) {
                    $groups[$key] = [
                        'category' => $key,
                        'opportunity_count' => 0,
                        'estimated_value' => 0.0,
                        'expected_revenue' => 0.0,
                    ];
                }

                $groups[$key]['opportunity_count']++;
                $groups[$key]['estimated_value'] += (float) $amount;
                $groups[$key]['expected_revenue'] += (float) $amount * $probability;
            }
        }

        return array_values(array_map(function (array $group) {
            $group['estimated_value'] = round($group['estimated_value'], 2);
            $group['expected_revenue'] = round($group['expected_revenue'], 2);

            return $group;
        }, $groups));
    }

    /**
     * @param  array<int, array<string, mixed>>  $opportunities
     * @return array<int, array<string, mixed>>
     */
    private function groupBreakdown(array $opportunities, callable $resolver, string $labelKey): array
    {
        $groups = [];

        foreach ($opportunities as $opportunity) {
            $resolved = $resolver($opportunity);
            $key = $resolved['key'];

            if (! isset($groups[$key])) {
                $groups[$key] = [
                    $labelKey . '_id' => $key === 'UNASSIGNED' ? null : (int) $key,
                    $labelKey => $resolved['label'],
                    'opportunity_count' => 0,
                    'estimated_value' => 0.0,
                    'expected_revenue' => 0.0,
                ];
            }

            $groups[$key]['opportunity_count']++;
            $groups[$key]['estimated_value'] += (float) $resolved['amount'];
            $groups[$key]['expected_revenue'] += (float) $resolved['amount'] * (float) $opportunity['probability'];
        }

        $groups = array_map(function (array $group) {
            $group['estimated_value'] = round($group['estimated_value'], 2);
            $group['expected_revenue'] = round($group['expected_revenue'], 2);

            return $group;
        }, $groups);

        usort($groups, fn (array $left, array $right) => $right['expected_revenue'] <=> $left['expected_revenue']);

        return array_values($groups);
    }

    /**
     * @return array<string, array{category: string, opportunity_count: int, estimated_value: float, expected_revenue: float}>
     */
    private function emptyCategoryGroups(): array
    {
        $groups = [];

        foreach (['LICENSE', 'HARDWARE', 'CLOUD', 'SERVICE'] as $category) {
            $groups[$category] = [
                'category' => $category,
                'opportunity_count' => 0,
                'estimated_value' => 0.0,
                'expected_revenue' => 0.0,
            ];
        }

        return $groups;
    }

    private function isHistorical(ForecastRun $run): bool
    {
        return $run->forecast_type === ForecastType::HISTORICAL->value;
    }

    /**
     * Rincian untuk forecast historis (tanpa opportunity): P50 hasil simulasi dibagi
     * menurut porsi pendapatan tiap principal/kategori pada periode data historis run.
     * estimated_value = pendapatan historis, expected_revenue = porsi x P50.
     *
     * @return array<int, array<string, mixed>>
     */
    private function historicalShares(ForecastRun $run, string $groupBy): array
    {
        try {
            return $this->computeHistoricalShares($run, $groupBy);
        } catch (\Throwable $exception) {
            // A breakdown must never take the whole results page down.
            report($exception);

            return [];
        }
    }

    private function computeHistoricalShares(ForecastRun $run, string $groupBy): array
    {
        $result = $run->result()->first();
        $projected = $result ? (float) ($result->p50 ?? $result->median ?? 0) : 0.0;

        $cutoff = $run->forecastStart()->copy()->subDay()->endOfDay();
        $end = $run->historicalEnd()->min($cutoff);

        $query = DB::table('sales_transaction_items')
            ->join('sales_transactions', 'sales_transactions.id', '=', 'sales_transaction_items.sales_transaction_id')
            ->join('products', 'products.id', '=', 'sales_transaction_items.product_id')
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->where('sales_transactions.validation_status', ValidationStatus::VALIDATED->value)
            ->whereBetween('sales_transactions.transaction_date', [
                $run->historicalStart()->toDateString(),
                $end->toDateString(),
            ]);

        // Aggregate in PHP (no GROUP BY on expressions) so the query behaves
        // the same on MySQL (ONLY_FULL_GROUP_BY) and SQLite.
        $typeColumns = array_values(array_filter(
            ['product_type', 'type'],
            fn (string $column) => Schema::hasColumn('products', $column)
        ));

        $columns = [
            'sales_transactions.id as trx_id',
            'sales_transaction_items.subtotal as amount',
            'products.principal_id as principal_id',
            'principals.name as principal_name',
        ];
        foreach ($typeColumns as $column) {
            $columns[] = "products.{$column} as type_{$column}";
        }

        $rows = $query->leftJoin('principals', 'principals.id', '=', 'products.principal_id')
            ->select($columns)
            ->get();

        $buckets = [];
        foreach ($rows as $row) {
            if ($groupBy === 'principal') {
                $key = $row->principal_id !== null ? (string) $row->principal_id : 'UNASSIGNED';
                $label = $row->principal_name ?: 'Unassigned';
            } else {
                $type = null;
                foreach ($typeColumns as $column) {
                    $value = $row->{"type_{$column}"} ?? null;
                    if ($value !== null && $value !== '') {
                        $type = strtoupper((string) $value);
                        break;
                    }
                }
                $key = in_array($type, ['LICENSE', 'HARDWARE', 'CLOUD', 'SERVICE'], true) ? $type : 'OTHER';
                $label = $key;
            }

            $buckets[$key] ??= ['id' => $key, 'label' => $label, 'revenue' => 0.0, 'trx' => []];
            $buckets[$key]['revenue'] += (float) $row->amount;
            $buckets[$key]['trx'][$row->trx_id] = true;
        }

        $total = array_sum(array_column($buckets, 'revenue'));
        if ($total <= 0) {
            return [];
        }

        $groups = [];
        foreach ($buckets as $bucket) {
            $revenue = $bucket['revenue'];
            $entry = $groupBy === 'principal'
                ? [
                    'principal_id' => $bucket['id'] === 'UNASSIGNED' ? null : (int) $bucket['id'],
                    'principal' => $bucket['label'],
                ]
                : ['category' => $bucket['label']];

            $groups[] = $entry + [
                'opportunity_count' => count($bucket['trx']),
                'estimated_value' => round($revenue, 2),
                'expected_revenue' => round($projected * $revenue / $total, 2),
                'share' => round($revenue / $total, 4),
            ];
        }

        $groups = array_values($groups);
        usort($groups, fn (array $a, array $b) => $b['expected_revenue'] <=> $a['expected_revenue']);

        return $groups;
    }
}
