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
    public function monthlyRevenue(ForecastRun $run, bool $excludeOpportunityRevenue = false): array
    {
        $cutoff = $run->forecastStart()->copy()->subDay()->endOfDay();
        $historicalStart = $run->historicalStart();
        $historicalEnd = $run->historicalEnd()->min($cutoff);

        // 1. Use the configured historical period when it spans at least 2 months.
        if ($historicalStart->lte($historicalEnd)) {
            $range = $this->monthlySeries($historicalStart, $historicalEnd, $excludeOpportunityRevenue);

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

        return $this->monthlySeries(Carbon::parse($earliest), $cutoff, $excludeOpportunityRevenue);
    }

    /**
     * Pendapatan PAID per bulan antara $from dan $to (inklusif). Bulan tanpa
     * transaksi diisi 0 agar distribusi tidak bias ke atas, dihitung dari bulan
     * pertama yang memiliki transaksi.
     *
     * @return array<string, float> key "YYYY-MM"
     */
    public function monthlySeriesByPeriod(Carbon $from, Carbon $to, bool $excludeOpportunityRevenue = false): array
    {
        $period = SqlDialect::yearMonth('transaction_date');

        $rows = $this->baseQuery($excludeOpportunityRevenue)
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->select(DB::raw("{$period} as period"), DB::raw('SUM(total_amount) as total'))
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
    public function simulate(ForecastRun $run, ?int $seed = null): array
    {
        $monthly = $this->monthlyRevenue($run);

        $start = $run->forecastStart()->copy()->startOfMonth();
        $end = $run->forecastEnd()->copy()->startOfMonth();
        $months = max(1, $start->diffInMonths($end) + 1);

        return $this->monteCarlo->simulateHistorical(
            $monthly,
            $run->simulation_count,
            10,
            $seed,
            $months
        );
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
            ->where('status', TransactionStatus::PAID->value)
            ->when($excludeOpportunityRevenue, fn ($query) => $query->whereNull('opportunity_id'));
    }
}
