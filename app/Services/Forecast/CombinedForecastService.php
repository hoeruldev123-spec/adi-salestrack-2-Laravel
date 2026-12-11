<?php

namespace App\Services\Forecast;

use App\Models\ForecastRun;

class CombinedForecastService
{
    public function __construct(
        private readonly MonteCarloService $monteCarlo,
        private readonly HistoricalForecastService $historical,
        private readonly OpportunityForecastService $opportunity,
    ) {}

    /**
     * Forecast gabungan = pendapatan run-rate historis + pipeline opportunity.
     *
     * Komponen historis hanya memakai transaksi yang TIDAK berasal dari
     * opportunity (opportunity_id kosong). Pendapatan dari opportunity sudah
     * diwakili oleh simulasi pipeline, sehingga jika ikut dihitung di komponen
     * historis, pendapatan yang sama akan terhitung dua kali (double counting).
     *
     * @return array<int, float>
     */
    public function simulate(ForecastRun $run, ?int $seed = null): array
    {
        $monthly = $this->historical->monthlyRevenue($run, excludeOpportunityRevenue: true);
        $opportunities = $this->opportunity->opportunities($run);

        $start = $run->forecastStart()->copy()->startOfMonth();
        $end = $run->forecastEnd()->copy()->startOfMonth();
        $months = max(1, $start->diffInMonths($end) + 1);

        return $this->monteCarlo->simulateCombined(
            $opportunities,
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
}
