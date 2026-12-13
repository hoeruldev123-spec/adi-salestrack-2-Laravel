<?php

namespace App\Services\Forecast;

use App\Enums\TransactionStatus;
use App\Models\ForecastRun;
use App\Models\SalesTransaction;
use App\Support\SqlDialect;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HistoricalForecastService
{
    public function __construct(private readonly MonteCarloService $monteCarlo) {}

    /**
     * Monthly historical revenue used as the base of the simulation.
     *
     * Hanya data SEBELUM awal periode forecast yang dipakai, agar tidak terjadi
     * kebocoran data (data leakage): model tidak boleh "melihat" pendapatan
     * aktual dari periode yang sedang diramalkan.
     *
     * @param  bool  $excludeOpportunityRevenue  true untuk forecast COMBINED:
     *                                            pendapatan yang berasal dari opportunity tidak dihitung di komponen
     *                                            historis, karena pipeline opportunity sudah disimulasikan terpisah.
     * @return array<int, float>
     */
    public function monthlyRevenue(ForecastRun $run, bool $excludeOpportunityRevenue = false, ?string $category = null): array
    {
        return array_values($this->monthlyRevenueByPeriod($run, $excludeOpportunityRevenue, $category));
    }

    /**
     * Sama dengan monthlyRevenue(), tetapi dengan key "YYYY-MM" agar posisi
     * bulan (dipakai oleh komponen tren) dapat diketahui.
     *
     * @param  string|null  $category  null = semua, PRODUCT = produk (lisensi/hardware/cloud), SERVICE = jasa
     * @return array<string, float>
     */
    public function monthlyRevenueByPeriod(ForecastRun $run, bool $excludeOpportunityRevenue = false, ?string $category = null): array
    {
        $cutoff = $run->forecastStart()->copy()->subDay()->endOfDay();
        $historicalStart = $run->historicalStart();
        $historicalEnd = $run->historicalEnd()->min($cutoff);

        // 1. Use the configured historical period when it spans at least 2 months.
        if ($historicalStart->lte($historicalEnd)) {
            $range = $this->monthlySeriesByPeriod($historicalStart, $historicalEnd, $excludeOpportunityRevenue, $category);

            if (count($range) >= 2) {
                return $range;
            }
        }

        // 2. Otherwise use all monthly revenue available before the forecast start.
        $earliest = $this->baseQuery($excludeOpportunityRevenue)
            ->where('transaction_date', '<=', $cutoff->toDateString())
            ->min('transaction_date');

        if (! $earliest) {
            return [];
        }

        return $this->monthlySeriesByPeriod(Carbon::parse($earliest), $cutoff, $excludeOpportunityRevenue, $category);
    }

    /**
     * Jarak (dalam bulan) dari bulan pertama deret historis ke bulan awal forecast.
     *
     * @param  array<string, float>  $series
     */
    public function forecastOffset(ForecastRun $run, array $series): int
    {
        if ($series === []) {
            return 0;
        }

        $first = Carbon::parse(array_key_first($series).'-01')->startOfMonth();

        return (int) $first->diffInMonths($run->forecastStart()->copy()->startOfMonth());
    }

    /**
     * Pendapatan PAID per bulan antara $from dan $to (inklusif). Bulan tanpa
     * transaksi diisi 0 agar distribusi tidak bias ke atas, dihitung dari bulan
     * pertama yang memiliki transaksi.
     *
     * @return array<string, float> key "YYYY-MM"
     */
    public function monthlySeriesByPeriod(Carbon $from, Carbon $to, bool $excludeOpportunityRevenue = false, ?string $category = null): array
    {
        $period = SqlDialect::yearMonth('transaction_date');
        $amount = $category === null ? 'SUM(total_amount)' : 'SUM(sales_transaction_items.subtotal)';

        $rows = $this->categoryQuery($this->baseQuery($excludeOpportunityRevenue), $category)
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->select(DB::raw("{$period} as period"), DB::raw("{$amount} as total"))
            ->groupBy(DB::raw($period))
            ->orderBy('period')
            ->pluck('total', 'period')
            ->map(fn ($value) => (float) $value)
            ->all();

        if (empty($rows)) {
            return [];
        }

        $series = [];
        $cursor = Carbon::parse(array_key_first($rows).'-01')->startOfMonth();
        $last = $to->copy()->startOfMonth();

        while ($cursor->lte($last)) {
            $key = $cursor->format('Y-m');
            $series[$key] = $rows[$key] ?? 0.0;
            $cursor->addMonth();
        }

        return $series;
    }

    /**
     * @return array<int, float>
     */
    public function monthlySeries(Carbon $from, Carbon $to, bool $excludeOpportunityRevenue = false): array
    {
        return array_values($this->monthlySeriesByPeriod($from, $to, $excludeOpportunityRevenue));
    }

    /**
     * @return array<int, float>
     */
    public function simulate(ForecastRun $run, ?int $seed = null, ?string $category = null): array
    {
        $series = $this->monthlyRevenueByPeriod($run, false, $category);

        $start = $run->forecastStart()->copy()->startOfMonth();
        $end = $run->forecastEnd()->copy()->startOfMonth();
        $months = max(1, $start->diffInMonths($end) + 1);

        if ($run->use_trend) {
            return $this->monteCarlo->simulateHistoricalTrend(
                array_values($series),
                $run->simulation_count,
                10,
                $seed,
                $this->forecastOffset($run, $series),
                $months
            );
        }

        return $this->monteCarlo->simulateHistorical(
            array_values($series),
            $run->simulation_count,
            10,
            $seed,
            $months
        );
    }

    /**
     * Estimasi pendapatan per kelompok produk dan jasa (Bab I RM-01): simulasi
     * yang sama dijalankan terpisah untuk pendapatan produk (lisensi, hardware,
     * cloud) dan pendapatan jasa (service).
     *
     * @return array<int, array<string, mixed>>
     */
    public function categoryBreakdown(ForecastRun $run, ?int $seed = null): array
    {
        $groups = [
            'PRODUCT' => 'Produk (lisensi, hardware, cloud)',
            'SERVICE' => 'Jasa (implementasi & support)',
        ];
        $rows = [];

        foreach ($groups as $key => $label) {
            $results = $this->simulate($run, $seed, $key);
            $stats = $this->monteCarlo->calculateStatistics($results);

            $rows[] = [
                'category' => $key,
                'label' => $label,
                'mean' => $stats['mean'],
                'worst_case' => $stats['p10'],
                'most_likely' => $stats['median'],
                'best_case' => $stats['p90'],
                'historical_total' => round(array_sum($this->monthlyRevenueByPeriod($run, false, $key)), 2),
            ];
        }

        return $rows;
    }

    public function statistics(ForecastRun $run, ?int $seed = null): array
    {
        $results = $this->simulate($run, $seed);

        return $this->monteCarlo->calculateStatistics(
            $results,
            $run->target_revenue !== null ? (float) $run->target_revenue : null
        );
    }

    private function baseQuery(bool $excludeOpportunityRevenue)
    {
        return SalesTransaction::query()
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->when($excludeOpportunityRevenue, fn ($query) => $query->whereNull('sales_transactions.opportunity_id'));
    }

    /**
     * Batasi query transaksi ke item produk atau jasa.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     */
    private function categoryQuery($query, ?string $category)
    {
        if ($category === null) {
            return $query;
        }

        $query->join('sales_transaction_items', 'sales_transaction_items.sales_transaction_id', '=', 'sales_transactions.id')
            ->join('products', 'products.id', '=', 'sales_transaction_items.product_id');

        $serviceCondition = "COALESCE(products.product_type, products.type) = 'SERVICE'";

        return $category === 'SERVICE'
            ? $query->whereRaw($serviceCondition)
            : $query->whereRaw("NOT ({$serviceCondition})");
    }
}
