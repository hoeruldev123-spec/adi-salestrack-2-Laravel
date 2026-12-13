<?php

namespace App\Services\Forecast;

use App\Enums\ForecastType;
use App\Enums\OpportunityStage;
use App\Models\ForecastRun;
use App\Models\ForecastScenario;
use App\Models\Opportunity;
use App\Models\SalesTransaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ForecastEvaluationService
{
    public const DEFAULT_BACKTEST_SEED = 42;

    /**
     * Compare a series of forecast values against actual values.
     *
     * @param  array<int, float>  $forecast
     * @param  array<int, float>  $actual
     */
    public function evaluate(array $forecast, array $actual): array
    {
        if (count($forecast) !== count($actual) || count($forecast) === 0) {
            throw new \InvalidArgumentException('Forecast and actual series must have the same non-empty length');
        }

        $absoluteErrors = [];
        $percentageErrors = [];
        $squaredErrors = [];

        foreach ($forecast as $index => $forecastValue) {
            $actualValue = $actual[$index];
            $error = $actualValue - $forecastValue;
            $absoluteErrors[] = abs($error);
            // Periode dengan aktual 0 tidak bisa dihitung persentase error-nya
            // (pembagian dengan nol), jadi dikeluarkan dari MAPE, bukan dianggap 0%.
            if ($actualValue != 0) {
                $percentageErrors[] = abs($error / $actualValue);
            }
            $squaredErrors[] = $error ** 2;
        }

        $mae = array_sum($absoluteErrors) / count($absoluteErrors);
        $mape = $percentageErrors !== []
            ? (array_sum($percentageErrors) / count($percentageErrors)) * 100
            : null;
        $rmse = sqrt(array_sum($squaredErrors) / count($squaredErrors));

        $totalForecast = array_sum($forecast);
        $totalActual = array_sum($actual);
        $bias = $totalActual - $totalForecast;

        return [
            'mae' => round($mae, 2),
            'mape' => $mape !== null ? round($mape, 2) : null,
            'rmse' => round($rmse, 2),
            'bias' => round($bias, 2),
            'total_forecast' => round($totalForecast, 2),
            'total_actual' => round($totalActual, 2),
        ];
    }

    /**
     * Evaluate a completed forecast run against actual revenue within its period.
     */
    public function evaluateRun(ForecastRun $run): array
    {
        if (! $run->result) {
            throw new \InvalidArgumentException('Forecast run has no result to evaluate');
        }

        $actual = $this->actualRevenue($run);
        $basis = $this->actualBasis($run);

        if ($actual === null) {
            return [
                'status' => 'NO_ACTUAL_DATA',
                'message' => 'No paid sales transactions found within the forecast period',
            ];
        }

        $metrics = $this->evaluate(
            [(float) $run->result->mean],
            [$actual]
        );


        return [
            'status' => 'EVALUATED',
            'actual_basis' => $basis,
            'forecast_type' => $run->forecast_type,
            'forecast_mean' => (float) $run->result->mean,
            'forecast_median' => (float) $run->result->median,
            'actual_revenue' => $actual,
            'absolute_error' => round(abs($actual - (float) $run->result->mean), 2),
            'metrics' => $metrics,
        ];
    }

    /**
     * Actual revenue for the run period, or null when no transaction exists.
     */
    public function actualRevenue(ForecastRun $run): ?float
    {
        $start = $run->forecastStart()->toDateString();
        $end = $run->forecastEnd()->toDateString();

        $actual = $this->actualRevenueForRun($run, $start, $end);

        return $actual > 0 ? $actual : null;
    }

    /**
     * Dasar pembanding nilai aktual untuk sebuah forecast run.
     *
     * - PIPELINE_OPPORTUNITIES: forecast OPPORTUNITY/SCENARIO hanya meramalkan
     *   opportunity yang ada di pipeline saat simulasi, maka aktualnya juga hanya
     *   pendapatan dari opportunity tersebut (apple-to-apple).
     * - ALL_PAID_REVENUE: forecast HISTORICAL/COMBINED meramalkan total
     *   pendapatan, maka aktualnya adalah seluruh transaksi PAID.
     */
    public function actualBasis(ForecastRun $run): string
    {
        return $this->pipelineOpportunityIds($run) !== []
            ? 'PIPELINE_OPPORTUNITIES'
            : 'ALL_PAID_REVENUE';
    }

    /**
     * @return array<int, int>
     */
    public function pipelineOpportunityIds(ForecastRun $run): array
    {
        if (! in_array($run->forecast_type, [ForecastType::OPPORTUNITY->value, ForecastType::SCENARIO->value], true)) {
            return [];
        }

        return $run->results()
            ->whereNotNull('opportunity_id')
            ->distinct()
            ->pluck('opportunity_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function actualRevenueForRun(ForecastRun $run, string $start, string $end): float
    {
        $ids = $this->pipelineOpportunityIds($run);

        if ($ids === []) {
            return $this->actualRevenueForPeriod($start, $end);
        }

        return $this->actualPipelineRevenue($ids, $start, $end);
    }

    /**
     * Pendapatan aktual yang berasal dari sekumpulan opportunity: transaksi PAID
     * yang terhubung ke opportunity tersebut, ditambah opportunity WON yang belum
     * memiliki transaksi PAID sama sekali (dinilai dengan nilai opportunity).
     *
     * @param  array<int, int>  $opportunityIds
     */
    public function actualPipelineRevenue(array $opportunityIds, string $start, string $end): float
    {
        if ($opportunityIds === []) {
            return 0.0;
        }

        $transactionRevenue = (float) SalesTransaction::query()
            ->where('status', 'PAID')
            ->whereIn('opportunity_id', $opportunityIds)
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('total_amount');

        $wonWithoutTransaction = Opportunity::query()
            ->whereIn('id', $opportunityIds)
            ->where('status', 'WON')
            ->whereDoesntHave('salesTransactions', fn ($query) => $query->where('status', 'PAID'))
            ->whereRaw('COALESCE(actual_closing_date, closing_date, expected_close_date) BETWEEN ? AND ?', [$start, $end])
            ->get(['id', 'value', 'estimated_value'])
            ->sum(fn (Opportunity $opportunity) => (float) ($opportunity->estimated_value ?: $opportunity->value));

        return $transactionRevenue + (float) $wonWithoutTransaction;
    }

    /**
     * Actual revenue for a date range, preferring realized sales transactions
     * and falling back to WON opportunities when no transaction exists.
     */
    public function actualRevenueForPeriod(string $start, string $end): float
    {
        $query = SalesTransaction::query()
            ->where('status', 'PAID')
            ->whereBetween('transaction_date', [$start, $end]);

        if ($query->exists()) {
            return (float) $query->sum('total_amount');
        }

        $oppQuery = Opportunity::query()
            ->where('status', 'WON')
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('actual_closing_date', [$start, $end])
                    ->orWhere(function ($query) use ($start, $end) {
                        $query->whereNull('actual_closing_date')
                            ->whereBetween('closing_date', [$start, $end]);
                    })
                    ->orWhere(function ($query) use ($start, $end) {
                        $query->whereNull('actual_closing_date')
                            ->whereNull('closing_date')
                            ->whereBetween('expected_close_date', [$start, $end]);
                    });
            });

        if ($oppQuery->exists()) {
            return (float) ($oppQuery->sum('estimated_value') ?: $oppQuery->sum('value'));
        }

        return 0.0;
    }

    /**
     * Monthly forecast vs actual comparison and MAPE evaluation.
     *
     * @return array<string, mixed>
     */
    public function monthlyEvaluation(ForecastRun $run): array
    {
        $start = $run->forecastStart()->copy()->startOfMonth();
        $end = $run->forecastEnd()->copy()->startOfMonth();
        $result = $run->result()->first();
        $forecastTotal = (float) ($run->predicted_revenue ?? $result?->mean ?? 0);

        $opportunities = app(OpportunityForecastService::class)->opportunities($run);
        $expectedByMonth = [];

        foreach ($opportunities as $opportunity) {
            if (! $opportunity['closing_date']) {
                continue;
            }

            $month = Carbon::parse($opportunity['closing_date'])->format('Y-m');
            $expectedByMonth[$month] = ($expectedByMonth[$month] ?? 0)
                + (float) $opportunity['value'] * (float) $opportunity['probability'];
        }

        $expectedTotal = array_sum($expectedByMonth);
        $monthCount = max(1, (int) $start->diffInMonths($end) + 1);
        $periods = [];
        $validErrors = [];
        $totalActual = 0.0;

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addMonth()) {
            $monthKey = $cursor->format('Y-m');
            $monthStart = $cursor->copy()->startOfMonth()->toDateString();
            $monthEnd = $cursor->copy()->endOfMonth()->toDateString();
            $actual = $this->actualRevenueForRun($run, $monthStart, $monthEnd);

            $forecast = $expectedTotal > 0
                ? (($expectedByMonth[$monthKey] ?? 0) / $expectedTotal) * $forecastTotal
                : $forecastTotal / $monthCount;

            $error = $actual > 0 ? abs($actual - $forecast) / $actual * 100 : null;

            if ($error !== null) {
                $validErrors[] = $error;
            }

            $totalActual += $actual;

            $periods[] = [
                'period' => $monthKey,
                'label' => $cursor->copy()->locale('id')->translatedFormat('F Y'),
                'forecast' => round($forecast, 2),
                'actual' => round($actual, 2),
                'error_percentage' => $error !== null ? round($error, 2) : null,
                'status' => $actual > 0 ? 'EVALUATED' : 'NO_ACTUAL',
            ];
        }

        $mape = count($validErrors) > 0
            ? round(array_sum($validErrors) / count($validErrors), 2)
            : null;

        if ($mape !== null) {
            $run->update([
                'actual_revenue' => round($totalActual, 2),
                'mape' => $mape,
            ]);
        }

        return [
            'forecast_run_id' => $run->id,
            'status' => $mape !== null ? 'EVALUATED' : 'NO_ACTUAL_DATA',
            'actual_basis' => $this->actualBasis($run),
            'forecast_period' => [
                'start' => $run->forecastStart()->toDateString(),
                'end' => $run->forecastEnd()->toDateString(),
            ],
            'periods' => $periods,
            'mape' => $mape,
            'interpretation' => $mape !== null
                ? $this->mapeInterpretation($mape)
                : 'MAPE tidak dapat dihitung karena belum ada pendapatan aktual pada periode forecast.',
            'evaluated_periods' => count($validErrors),
            'skipped_periods' => count($periods) - count($validErrors),
            'forecast_revenue' => round($forecastTotal, 2),
            'actual_revenue' => round($totalActual, 2),
            'total_forecast' => round(array_sum(array_column($periods, 'forecast')), 2),
            'total_actual' => round($totalActual, 2),
        ];
    }

    public function mapeInterpretation(float $mape): string
    {
        return match (true) {
            $mape < 10 => 'Akurasi sangat baik',
            $mape <= 20 => 'Akurasi baik',
            $mape <= 50 => 'Akurasi cukup',
            default => 'Akurasi rendah',
        };
    }

    /**
     * Backtest metode HISTORICAL (rolling origin / walk-forward).
     *
     * Untuk setiap bulan uji, simulasi Monte Carlo hanya dilatih dengan data
     * bulan-bulan SEBELUMNYA, lalu hasilnya dibandingkan dengan pendapatan
     * aktual bulan tersebut. Sebagai pembanding, dihitung juga dua baseline
     * sederhana: naive (nilai bulan sebelumnya) dan moving average 3 bulan.
     * Metode Monte Carlo dianggap bernilai jika error-nya lebih kecil dari baseline.
     *
     * @return array<string, mixed>
     */
    public function historicalBacktest(ForecastRun $run, int $periods = 6, ?int $seed = null): array
    {
        $periods = max(1, min($periods, 24));
        $seed ??= self::DEFAULT_BACKTEST_SEED;
        $monthly = app(HistoricalForecastService::class)->monthlyRevenue($run);

        if (count($monthly) < $periods + 2) {
            throw new \InvalidArgumentException(
                'Not enough historical data for backtest: need at least '.($periods + 2).' months, found '.count($monthly)
            );
        }

        $monteCarlo = app(MonteCarloService::class);

        $perPeriod = [];
        $forecastSeries = [];
        $naiveSeries = [];
        $movingAverageSeries = [];
        $actualSeries = [];

        for ($i = 0; $i < $periods; $i++) {
            $training = array_slice($monthly, 0, count($monthly) - $periods + $i);
            $actualValue = $monthly[count($monthly) - $periods + $i];

            $results = $monteCarlo->simulateHistorical(
                $training,
                min($run->simulation_count ?: 1000, 10000),
                10,
                $seed + $i
            );
            $statistics = $monteCarlo->calculateStatistics($results);

            $naive = (float) end($training);
            $movingAverage = array_sum(array_slice($training, -3)) / min(3, count($training));

            $forecastSeries[] = $statistics['mean'];
            $naiveSeries[] = $naive;
            $movingAverageSeries[] = $movingAverage;
            $actualSeries[] = $actualValue;

            $perPeriod[] = [
                'period_index' => $i + 1,
                'forecast' => $statistics['mean'],
                'p10' => $statistics['p10'],
                'p90' => $statistics['p90'],
                'within_p10_p90' => $actualValue >= $statistics['p10'] && $actualValue <= $statistics['p90'],
                'naive_forecast' => round($naive, 2),
                'moving_average_forecast' => round($movingAverage, 2),
                'actual' => $actualValue,
                'absolute_error' => round(abs($actualValue - $statistics['mean']), 2),
            ];
        }

        $metrics = $this->evaluate($forecastSeries, $actualSeries);
        $baselines = [
            'naive' => $this->evaluate($naiveSeries, $actualSeries),
            'moving_average_3' => $this->evaluate($movingAverageSeries, $actualSeries),
        ];

        return [
            'method' => 'HISTORICAL_MONTE_CARLO',
            'seed' => $seed,
            'periods' => $perPeriod,
            'metrics' => $metrics,
            'baselines' => $baselines,
            'interval_coverage' => $this->coverage($perPeriod),
            'comparison' => $this->compareWithBaselines($metrics, $baselines),
        ];
    }

    /**
     * Backtest TAHUNAN untuk Monte Carlo historis (Bab I RM-03).
     *
     * Untuk setiap tahun uji Y, simulasi hanya dilatih dengan data sampai akhir
     * tahun Y-1 (prediksi 1 tahun ke depan) atau Y-2 (lompat 1 tahun, sama
     * seperti memprediksi 2027 dari data s.d. 2025). Nilai prediksi (P50 /
     * most likely) dibandingkan dengan pendapatan aktual tahun Y, lalu MAPE
     * dihitung dari seluruh tahun uji. Dijalankan untuk metode biasa dan
     * metode dengan komponen tren agar keduanya dapat dibandingkan.
     *
     * @return array<string, mixed>
     */
    public function annualBacktest(ForecastRun $run, ?int $seed = null): array
    {
        $seed ??= self::DEFAULT_BACKTEST_SEED;
        $historical = app(HistoricalForecastService::class);
        $monteCarlo = app(MonteCarloService::class);
        $iterations = min($run->simulation_count ?: 10000, 10000);

        $lastDate = SalesTransaction::query()
            ->where('status', \App\Enums\TransactionStatus::PAID->value)
            ->max('transaction_date');

        if (! $lastDate) {
            throw new \InvalidArgumentException('Belum ada transaksi untuk backtest tahunan.');
        }

        $series = $historical->monthlySeriesByPeriod(
            $run->historicalStart()->copy()->startOfMonth(),
            Carbon::parse($lastDate)->endOfMonth()
        );

        if (count($series) < 36) {
            throw new \InvalidArgumentException(
                'Backtest tahunan membutuhkan minimal 36 bulan data, tersedia '.count($series).' bulan.'
            );
        }

        $keys = array_keys($series);
        $values = array_values($series);
        $firstYear = (int) substr($keys[0], 0, 4);
        $lastYear = (int) substr(end($keys), 0, 4);

        $variants = [
            ['key' => 'plain_1y', 'use_trend' => false, 'gap' => 0, 'label' => 'Monte Carlo historis, prediksi 1 tahun ke depan'],
            ['key' => 'trend_1y', 'use_trend' => true, 'gap' => 0, 'label' => 'Monte Carlo historis + tren, prediksi 1 tahun ke depan'],
            ['key' => 'plain_2y', 'use_trend' => false, 'gap' => 1, 'label' => 'Monte Carlo historis, lompat 1 tahun'],
            ['key' => 'trend_2y', 'use_trend' => true, 'gap' => 1, 'label' => 'Monte Carlo historis + tren, lompat 1 tahun'],
        ];

        $results = [];

        foreach ($variants as $variant) {
            $rows = [];
            $forecasts = [];
            $actuals = [];

            for ($year = $firstYear + 2; $year <= $lastYear; $year++) {
                $trainEndKey = sprintf('%04d-12', $year - 1 - $variant['gap']);
                $trainingCount = count(array_filter($keys, fn ($key) => $key <= $trainEndKey));

                if ($trainingCount < 24) {
                    continue;
                }

                $yearIndexes = array_keys(array_filter($keys, fn ($key) => str_starts_with($key, $year.'-')));
                if ($yearIndexes === []) {
                    continue;
                }

                $training = array_slice($values, 0, $trainingCount);
                $offset = $yearIndexes[0];
                $months = count($yearIndexes);
                $actual = array_sum(array_map(fn ($index) => $values[$index], $yearIndexes));
                $rowSeed = $seed + $year * 10 + $variant['gap'];

                $simulated = $variant['use_trend']
                    ? $monteCarlo->simulateHistoricalTrend($training, $iterations, 10, $rowSeed, $offset, $months)
                    : $monteCarlo->simulateHistorical($training, $iterations, 10, $rowSeed, $months);
                $stats = $monteCarlo->calculateStatistics($simulated);

                $forecasts[] = $stats['median'];
                $actuals[] = $actual;

                $rows[] = [
                    'year' => $year,
                    'months' => $months,
                    'training_period' => ['start' => $keys[0], 'end' => $keys[$trainingCount - 1]],
                    'actual' => round($actual, 2),
                    'forecast' => $stats['median'],
                    'mean' => $stats['mean'],
                    'p10' => $stats['p10'],
                    'p90' => $stats['p90'],
                    'within_p10_p90' => $actual >= $stats['p10'] && $actual <= $stats['p90'],
                    'absolute_error' => round(abs($actual - $stats['median']), 2),
                    'error_percentage' => $actual > 0 ? round(abs($actual - $stats['median']) / $actual * 100, 2) : null,
                ];
            }

            if ($rows === []) {
                continue;
            }

            $metrics = $this->evaluate($forecasts, $actuals);

            $results[] = array_merge($variant, [
                'gap_years' => $variant['gap'],
                'rows' => $rows,
                'mape' => $metrics['mape'],
                'accuracy' => $metrics['mape'] !== null ? round(100 - $metrics['mape'], 2) : null,
                'mae' => $metrics['mae'],
                'interpretation' => $metrics['mape'] !== null ? $this->mapeInterpretation($metrics['mape']) : null,
                'interval_coverage' => round(count(array_filter($rows, fn ($row) => $row['within_p10_p90'])) / count($rows) * 100, 2),
            ]);
        }

        return [
            'method' => 'ANNUAL_BACKTEST',
            'point_forecast' => 'P50 (most likely)',
            'seed' => $seed,
            'iterations' => $iterations,
            'data_period' => ['start' => $keys[0], 'end' => end($keys)],
            'variants' => $results,
            'note' => (int) substr(end($keys), 5, 2) < 12
                ? 'Tahun '.$lastYear.' hanya berisi data sampai '.end($keys).'; prediksi tahun itu dihitung untuk bulan yang sama.'
                : null,
        ];
    }

    /**
     * Backtest metode OPPORTUNITY (metode utama).
     *
     * Untuk setiap bulan uji M, pipeline direkonstruksi seperti pada tanggal
     * 1 bulan M (snapshot): opportunity yang sudah dibuat sebelum tanggal itu,
     * belum ditutup, dan dijadwalkan closing di bulan M. Stage tiap opportunity
     * diambil dari riwayat stage pada tanggal tersebut, dan probabilitas stage
     * dihitung hanya dari opportunity yang sudah ditutup SEBELUM tanggal itu,
     * sehingga tidak ada kebocoran data. Hasil simulasi dibandingkan dengan
     * pendapatan aktual dari opportunity yang sama.
     *
     * Baseline pembanding: weighted pipeline memakai probabilitas default per
     * stage (10/30/50/70/90%) yang umum dipakai tanpa data historis.
     *
     * @return array<string, mixed>
     */
    public function pipelineBacktest(ForecastRun $run, int $periods = 6, ?int $seed = null): array
    {
        $periods = max(1, min($periods, 24));
        $seed ??= self::DEFAULT_BACKTEST_SEED;
        $monteCarlo = app(MonteCarloService::class);
        $stageProbabilities = app(StageProbabilityService::class);
        $firstMonth = $run->forecastStart()->copy()->startOfMonth()->subMonths($periods);

        $perPeriod = [];
        $forecastSeries = [];
        $baselineSeries = [];
        $actualSeries = [];

        for ($i = 0; $i < $periods; $i++) {
            $cutoff = $firstMonth->copy()->addMonths($i);
            $monthEnd = $cutoff->copy()->endOfMonth();

            $snapshot = $this->pipelineSnapshot($cutoff, $monthEnd, $run->principal_id);

            if ($snapshot->isEmpty()) {
                $perPeriod[] = [
                    'period_index' => $i + 1,
                    'period' => $cutoff->format('Y-m'),
                    'status' => 'NO_PIPELINE',
                    'opportunity_count' => 0,
                ];

                continue;
            }

            $closedBefore = Opportunity::query()
                ->whereIn('status', ['WON', 'LOST'])
                ->whereRaw('COALESCE(actual_closing_date, closing_date, expected_close_date) < ?', [$cutoff->toDateString()])
                ->when($run->principal_id, fn ($query, $principalId) => $query->where('principal_id', $principalId))
                ->with('stageHistories:id,opportunity_id,previous_stage,current_stage,changed_at')
                ->get(['id', 'stage', 'progress', 'status', 'actual_closing_date', 'closing_date', 'expected_close_date']);

            $report = $stageProbabilities->calculate($closedBefore, '-', $cutoff->copy()->subDay()->toDateString());

            $simulationInput = [];
            $baseline = 0.0;

            foreach ($snapshot as $item) {
                $probability = $report['stages'][$item['stage']]['probability']
                    ?? ((OpportunityStage::tryFrom($item['stage'])?->defaultProbability() ?? 10) / 100);
                $defaultProbability = (OpportunityStage::tryFrom($item['stage'])?->defaultProbability() ?? 10) / 100;

                $simulationInput[] = ['id' => $item['id'], 'value' => $item['value'], 'probability' => $probability];
                $baseline += $item['value'] * $defaultProbability;
            }

            $statistics = $monteCarlo->calculateStatistics(
                $monteCarlo->simulateOpportunities($simulationInput, min($run->simulation_count ?: 1000, 10000), $seed + $i)
            );

            $actual = $this->actualPipelineRevenue(
                $snapshot->pluck('id')->all(),
                $cutoff->toDateString(),
                $monthEnd->toDateString()
            );

            $forecastSeries[] = $statistics['mean'];
            $baselineSeries[] = round($baseline, 2);
            $actualSeries[] = round($actual, 2);

            $perPeriod[] = [
                'period_index' => $i + 1,
                'period' => $cutoff->format('Y-m'),
                'status' => 'EVALUATED',
                'opportunity_count' => $snapshot->count(),
                'pipeline_value' => round($snapshot->sum('value'), 2),
                'forecast' => $statistics['mean'],
                'p10' => $statistics['p10'],
                'p90' => $statistics['p90'],
                'within_p10_p90' => $actual >= $statistics['p10'] && $actual <= $statistics['p90'],
                'baseline_forecast' => round($baseline, 2),
                'actual' => round($actual, 2),
                'absolute_error' => round(abs($actual - $statistics['mean']), 2),
            ];
        }

        if ($forecastSeries === []) {
            throw new \InvalidArgumentException('Not enough historical pipeline data for backtest');
        }

        $metrics = $this->evaluate($forecastSeries, $actualSeries);
        $baselines = [
            'default_stage_probability' => $this->evaluate($baselineSeries, $actualSeries),
        ];

        return [
            'method' => 'OPPORTUNITY_MONTE_CARLO',
            'seed' => $seed,
            'periods' => $perPeriod,
            'metrics' => $metrics,
            'baselines' => $baselines,
            'interval_coverage' => $this->coverage($perPeriod),
            'comparison' => $this->compareWithBaselines($metrics, $baselines),
        ];
    }

    /**
     * Rekonstruksi pipeline pada tanggal $cutoff untuk opportunity yang
     * dijadwalkan closing sampai $monthEnd.
     *
     * @return Collection<int, array{id: int, stage: string, value: float}>
     */
    private function pipelineSnapshot(Carbon $cutoff, Carbon $monthEnd, ?int $principalId): Collection
    {
        $cutoffDate = $cutoff->toDateString();

        return Opportunity::query()
            ->where('created_at', '<', $cutoff->toDateTimeString())
            ->where(function ($query) use ($cutoffDate) {
                // Masih terbuka pada tanggal cutoff.
                $query->where('status', 'OPEN')
                    ->orWhere(function ($query) use ($cutoffDate) {
                        $query->whereIn('status', ['WON', 'LOST'])
                            ->whereRaw('COALESCE(actual_closing_date, closing_date, expected_close_date) >= ?', [$cutoffDate]);
                    });
            })
            ->whereRaw('COALESCE(expected_close_date, closing_date) BETWEEN ? AND ?', [$cutoffDate, $monthEnd->toDateString()])
            ->when($principalId, fn ($query) => $query->where('principal_id', $principalId))
            ->with(['stageHistories' => fn ($query) => $query->orderBy('changed_at')->orderBy('id')])
            ->get(['id', 'stage', 'progress', 'value', 'estimated_value', 'created_at'])
            ->map(function (Opportunity $opportunity) use ($cutoff) {
                $value = (float) ($opportunity->estimated_value ?: $opportunity->value);

                if ($value <= 0) {
                    return null;
                }

                return [
                    'id' => $opportunity->id,
                    'stage' => $this->stageAt($opportunity, $cutoff),
                    'value' => $value,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Stage opportunity pada suatu tanggal berdasarkan riwayat stage.
     */
    private function stageAt(Opportunity $opportunity, Carbon $date): string
    {
        $histories = $opportunity->stageHistories;
        $before = $histories->filter(fn ($history) => $history->changed_at && $history->changed_at->lt($date))->last();

        if ($before) {
            return strtoupper((string) $before->current_stage);
        }

        $firstAfter = $histories->first(fn ($history) => $history->changed_at && $history->changed_at->gte($date));

        if ($firstAfter && $firstAfter->previous_stage) {
            return strtoupper((string) $firstAfter->previous_stage);
        }

        return strtoupper((string) ($opportunity->stage ?: $opportunity->progress ?: 'LEAD'));
    }

    /**
     * Persentase bulan di mana nilai aktual berada di dalam rentang P10-P90.
     * Untuk interval 80%, nilai ideal mendekati 80%.
     *
     * @param  array<int, array<string, mixed>>  $periods
     */
    private function coverage(array $periods): ?float
    {
        $evaluated = array_filter($periods, fn ($period) => array_key_exists('within_p10_p90', $period));

        if ($evaluated === []) {
            return null;
        }

        $inside = count(array_filter($evaluated, fn ($period) => $period['within_p10_p90']));

        return round($inside / count($evaluated) * 100, 2);
    }

    /**
     * @param  array<string, float>  $metrics
     * @param  array<string, array<string, float>>  $baselines
     * @return array<string, mixed>
     */
    private function compareWithBaselines(array $metrics, array $baselines): array
    {
        $bestBaseline = null;

        foreach ($baselines as $name => $baselineMetrics) {
            if ($bestBaseline === null || $baselineMetrics['mae'] < $baselines[$bestBaseline]['mae']) {
                $bestBaseline = $name;
            }
        }

        $bestMae = $baselines[$bestBaseline]['mae'];
        $improvement = $bestMae > 0 ? round((1 - $metrics['mae'] / $bestMae) * 100, 2) : null;

        return [
            'best_baseline' => $bestBaseline,
            'monte_carlo_beats_best_baseline' => $metrics['mae'] < $bestMae,
            'mae_improvement_percent' => $improvement,
            'note' => 'Perbandingan memakai MAE (semakin kecil semakin akurat). Improvement positif berarti Monte Carlo lebih akurat daripada baseline terbaik.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function compareScenarioToBaseline(ForecastRun $run, ForecastScenario $scenario, ?int $seed = null): array
    {
        $base = app(OpportunityForecastService::class)->statistics($run, $seed);
        $scenarioStats = app(ScenarioForecastService::class)->statistics($run, $scenario, $seed);

        $baseMean = (float) $base['mean'];
        $scenarioMean = (float) $scenarioStats['mean'];

        return [
            'scenario_name' => $scenario->name,
            'baseline_forecast' => $baseMean,
            'scenario_forecast' => $scenarioMean,
            'difference' => round($scenarioMean - $baseMean, 2),
            'potential_increase' => $scenarioMean > $baseMean ? round($scenarioMean - $baseMean, 2) : 0,
            'baseline_target_probability' => $base['target_probability'],
            'scenario_target_probability' => $scenarioStats['target_probability'],
        ];
    }
}
