<?php

namespace App\Services\Forecast;

use App\Enums\OpportunityStage;
use App\Enums\OpportunityStatus;
use App\Models\ForecastRun;
use App\Models\Opportunity;
use Illuminate\Support\Collection;

class StageProbabilityService
{
    /**
     * Calculate empirical win probability per sales stage from WON and LOST
     * opportunities in the configured historical period.
     *
     * Metode: conversion rate funnel. Untuk setiap stage S, peluang menang
     * dihitung sebagai
     *
     *     P(WON | pernah mencapai S) = jumlah WON yang mencapai S
     *                                  / jumlah opportunity tertutup yang mencapai S
     *
     * Opportunity dianggap "mencapai" semua stage sampai stage tertinggi yang
     * tercatat (stage saat ini maupun riwayat stage). Opportunity WON dianggap
     * telah melewati seluruh stage, karena deal yang menang pasti sudah sampai
     * tahap closing. Dengan cara ini, deal LOST yang gugur di stage awal tetap
     * ikut dihitung sebagai kegagalan di stage-stage yang sempat dilaluinya, sehingga
     * tidak terjadi bias "stage terakhir" (survivorship bias).
     *
     * @return array{
     *     period: array{start: string, end: string},
     *     method: string,
     *     stages: array<string, array{
     *         stage: string, won: int, lost: int, total: int,
     *         probability: float, probability_percent: float,
     *         source: string, warning: string|null
     *     }>,
     *     overall_win_rate: float|null,
     *     warnings: array<int, string>
     * }
     */
    public function forRun(ForecastRun $run): array
    {
        $start = $run->historicalStart();
        $end = $run->historicalEnd();
        $forecastStart = $run->forecastStart();

        if ($end->gte($forecastStart)) {
            $end = $forecastStart->copy()->subDay()->endOfDay();
        }

        if ($end->lt($start)) {
            $start = $end->copy()->subYears((int) config('salestrack.forecast.default_historical_years', 5));
        }

        $opportunities = Opportunity::query()
            ->whereIn('status', [OpportunityStatus::WON->value, OpportunityStatus::LOST->value])
            ->whereRaw(
                'COALESCE(actual_closing_date, closing_date, expected_close_date, DATE(created_at)) BETWEEN ? AND ?',
                [$start->toDateString(), $end->toDateString()]
            )
            ->with('stageHistories:id,opportunity_id,previous_stage,current_stage')
            ->get(['id', 'stage', 'progress', 'probability', 'status', 'actual_closing_date', 'closing_date', 'expected_close_date', 'created_at']);

        return $this->calculate($opportunities, $start->toDateString(), $end->toDateString());
    }

    /**
     * Hitung probabilitas per stage dari kumpulan opportunity WON/LOST.
     *
     * @param  Collection<int, Opportunity>  $opportunities
     */
    public function calculate(Collection $opportunities, string $periodStart, string $periodEnd): array
    {
        $order = $this->stageOrder();
        $lastIndex = count($order) - 1;
        $buckets = $this->emptyBuckets();
        $won = 0;
        $lost = 0;

        foreach ($opportunities as $opportunity) {
            $isWon = $opportunity->status === OpportunityStatus::WON->value;
            $reachedIndex = $isWon ? $lastIndex : $this->highestStageIndex($opportunity, $order);

            if ($isWon) {
                $won++;
            } else {
                $lost++;
            }

            for ($i = 0; $i <= $reachedIndex; $i++) {
                $stage = $order[$i];

                if ($isWon) {
                    $buckets[$stage]['won']++;
                } else {
                    $buckets[$stage]['lost']++;
                }

                $buckets[$stage]['total']++;
            }
        }

        $minimumSamples = max(1, (int) config('salestrack.forecast.min_stage_samples', 5));
        $stages = [];
        $warnings = [];

        foreach ($buckets as $stage => $bucket) {
            $total = $bucket['won'] + $bucket['lost'];
            $warning = null;

            if ($total >= $minimumSamples) {
                $probability = $total > 0 ? $bucket['won'] / $total : 0.0;
                $source = 'HISTORICAL';
            } else {
                $probability = $this->fallbackProbability($stage);
                $source = 'FALLBACK';
                $warning = $total === 0
                    ? "Belum ada data historis WON/LOST pada stage {$stage}; digunakan probabilitas fallback."
                    : "Data historis stage {$stage} hanya {$total} opportunity (minimum {$minimumSamples}); digunakan probabilitas fallback.";
                $warnings[] = $warning;
            }

            $stages[$stage] = [
                'stage' => $stage,
                'won' => $bucket['won'],
                'lost' => $bucket['lost'],
                'total' => $total,
                'probability' => round($probability, 6),
                'probability_percent' => round($probability * 100, 2),
                'source' => $source,
                'warning' => $warning,
            ];
        }

        $closedTotal = $won + $lost;

        return [
            'period' => [
                'start' => $periodStart,
                'end' => $periodEnd,
            ],
            'method' => 'FUNNEL_STAGE_REACHED',
            'stages' => $stages,
            'overall_win_rate' => $closedTotal > 0 ? round($won / $closedTotal, 6) : null,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function stageOrder(): array
    {
        return array_map(fn (OpportunityStage $stage) => $stage->value, OpportunityStage::cases());
    }

    /**
     * Index stage tertinggi yang pernah dicapai sebuah opportunity, dilihat dari
     * stage saat ini dan seluruh riwayat perubahan stage.
     *
     * @param  array<int, string>  $order
     */
    private function highestStageIndex(Opportunity $opportunity, array $order): int
    {
        $candidates = [$opportunity->stage, $opportunity->progress];

        /** @var Collection<int, \App\Models\OpportunityStageHistory> $histories */
        $histories = $opportunity->stageHistories ?? collect();

        foreach ($histories as $history) {
            $candidates[] = $history->previous_stage;
            $candidates[] = $history->current_stage;
        }

        $highest = 0;

        foreach ($candidates as $candidate) {
            $index = array_search(strtoupper(trim((string) $candidate)), $order, true);

            if ($index !== false && $index > $highest) {
                $highest = $index;
            }
        }

        return $highest;
    }

    /**
     * @return array<string, array{won: int, lost: int, total: int}>
     */
    private function emptyBuckets(): array
    {
        $buckets = [];

        foreach (OpportunityStage::cases() as $stage) {
            $buckets[$stage->value] = ['won' => 0, 'lost' => 0, 'total' => 0];
        }

        return $buckets;
    }

    private function fallbackProbability(string $stage): float
    {
        $enum = OpportunityStage::tryFrom($stage);

        return ($enum?->defaultProbability() ?? 10) / 100;
    }
}
