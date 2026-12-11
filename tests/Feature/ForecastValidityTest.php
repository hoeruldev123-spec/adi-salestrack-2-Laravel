<?php

namespace Tests\Feature;

use App\Enums\ForecastType;
use App\Enums\OpportunityStatus;
use App\Enums\Role;
use App\Models\Company;
use App\Models\ForecastRun;
use App\Models\Opportunity;
use App\Models\OpportunityStageHistory;
use App\Models\SalesTransaction;
use App\Services\Forecast\CombinedForecastService;
use App\Services\Forecast\ForecastEvaluationService;
use App\Services\Forecast\HistoricalForecastService;
use App\Services\Forecast\StageProbabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

/**
 * Pengujian validitas metode forecast: probabilitas stage, kebocoran data,
 * double counting pada COMBINED, dan backtest dengan baseline.
 */
class ForecastValidityTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private ?array $owner = null;

    /**
     * Pemilik bersama untuk data uji (menghindari factory membuat role ganda).
     *
     * @return array{user_id: int, company_id: int}
     */
    private function owner(): array
    {
        return $this->owner ??= [
            'user_id' => $this->actor(Role::SALES->value)->id,
            'company_id' => Company::factory()->create()->id,
        ];
    }

    private function manager(): \App\Models\User
    {
        return \App\Models\User::whereHas('role', fn ($q) => $q->where('name', Role::SALES_MANAGER->value))->first()
            ?? $this->actor(Role::SALES_MANAGER->value);
    }

    private function makeRun(array $overrides = []): ForecastRun
    {
        return ForecastRun::create(array_merge([
            'name' => 'Validity Run',
            'forecast_type' => ForecastType::OPPORTUNITY->value,
            'historical_start_date' => '2025-01-01',
            'historical_end_date' => '2025-12-31',
            'forecast_start_date' => '2026-01-01',
            'forecast_end_date' => '2026-01-31',
            'simulation_count' => 2000,
            'confidence_level' => 90,
            'status' => 'COMPLETED',
            'created_by' => $this->manager()->id,
        ], $overrides));
    }

    private function closedOpportunity(string $status, string $stage, string $closeDate, float $value = 100_000_000): Opportunity
    {
        return Opportunity::factory()->create($this->owner() + [
            'stage' => $stage,
            'status' => $status,
            'probability' => $status === 'WON' ? 100 : 0,
            'value' => $value,
            'closing_date' => $closeDate,
            'expected_close_date' => $closeDate,
            'actual_closing_date' => $closeDate,
        ]);
    }

    private function paid(string $date, float $amount, ?int $opportunityId = null): SalesTransaction
    {
        return SalesTransaction::factory()->create($this->owner() + [
            'opportunity_id' => $opportunityId,
            'transaction_date' => $date,
            'total_amount' => $amount,
            'status' => 'PAID',
        ]);
    }

    public function test_stage_probability_counts_lost_deals_at_every_stage_they_reached(): void
    {
        // 5 deal menang, 5 gugur di LEAD, 5 gugur di NEGOTIATION.
        for ($i = 0; $i < 5; $i++) {
            $this->closedOpportunity('WON', 'CLOSING', '2025-06-01');
            $this->closedOpportunity('LOST', 'LEAD', '2025-06-01');
            $this->closedOpportunity('LOST', 'NEGOTIATION', '2025-06-01');
        }

        $report = app(StageProbabilityService::class)->forRun($this->makeRun());
        $p = fn (string $stage) => $report['stages'][$stage]['probability_percent'];

        $this->assertSame('FUNNEL_STAGE_REACHED', $report['method']);
        // Metode lama (stage terakhir) memberi LEAD 0%, NEGOTIATION 0%, CLOSING 100%.
        $this->assertEqualsWithDelta(33.33, $p('LEAD'), 0.01);          // 5 / 15
        $this->assertEqualsWithDelta(50.0, $p('QUALIFICATION'), 0.01);  // 5 / 10
        $this->assertEqualsWithDelta(50.0, $p('NEGOTIATION'), 0.01);    // 5 / 10
        $this->assertEqualsWithDelta(100.0, $p('CLOSING'), 0.01);       // 5 / 5
        $this->assertLessThanOrEqual($p('NEGOTIATION'), $p('LEAD'));
    }

    public function test_stage_history_raises_the_highest_reached_stage(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->closedOpportunity('WON', 'CLOSING', '2025-06-01');
            // Stage saat ini sudah diturunkan ke LEAD, tetapi riwayat mencatat pernah sampai PROPOSAL.
            $lost = $this->closedOpportunity('LOST', 'LEAD', '2025-06-01');
            OpportunityStageHistory::create([
                'opportunity_id' => $lost->id,
                'previous_stage' => 'QUALIFICATION',
                'current_stage' => 'PROPOSAL',
                'previous_probability' => 30,
                'current_probability' => 50,
                'changed_at' => '2025-05-01 10:00:00',
            ]);
        }

        $report = app(StageProbabilityService::class)->forRun($this->makeRun());

        $this->assertSame(10, $report['stages']['PROPOSAL']['total']);
        $this->assertEqualsWithDelta(50.0, $report['stages']['PROPOSAL']['probability_percent'], 0.01);
        $this->assertSame(5, $report['stages']['NEGOTIATION']['total']);
    }

    public function test_historical_series_ignores_revenue_from_forecast_period(): void
    {
        $this->paid('2025-10-15', 100_000_000);
        $this->paid('2025-12-15', 300_000_000);
        // Data di dalam periode forecast tidak boleh ikut dipakai sebagai data latih.
        $this->paid('2026-01-10', 9_999_000_000);

        $series = app(HistoricalForecastService::class)->monthlyRevenue($this->makeRun([
            'forecast_type' => ForecastType::HISTORICAL->value,
        ]));

        // Okt, Nov (0, diisi), Des.
        $this->assertSame([100_000_000.0, 0.0, 300_000_000.0], $series);
    }

    public function test_historical_forecast_runs_end_to_end_on_any_database(): void
    {
        foreach (['2025-07-10', '2025-08-10', '2025-09-10', '2025-10-10', '2025-11-10', '2025-12-10'] as $date) {
            $this->paid($date, 200_000_000);
        }

        $manager = $this->manager();

        $runId = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/forecasting/run', [
                'forecast_name' => 'Historical',
                'forecast_type' => ForecastType::HISTORICAL->value,
                'historical_start_date' => '2025-01-01',
                'historical_end_date' => '2025-12-31',
                'forecast_start_date' => '2026-01-01',
                'forecast_end_date' => '2026-01-31',
                'simulation_count' => 500,
            ])
            ->assertCreated()
            ->json('data.forecast_run_id');

        $run = ForecastRun::findOrFail($runId);
        $this->assertSame('COMPLETED', $run->status);
        $this->assertEqualsWithDelta(200_000_000, (float) $run->predicted_revenue, 1);
    }

    public function test_combined_forecast_does_not_double_count_opportunity_revenue(): void
    {
        // Riwayat: 100 jt/bulan run-rate + 500 jt/bulan dari opportunity yang dimenangkan.
        foreach (['2025-10-05', '2025-11-05', '2025-12-05'] as $date) {
            $this->paid($date, 100_000_000);
            $won = $this->closedOpportunity('WON', 'CLOSING', $date, 500_000_000);
            $this->paid($date, 500_000_000, $won->id);
        }

        $run = $this->makeRun(['forecast_type' => ForecastType::COMBINED->value, 'simulation_count' => 1000]);

        $this->assertSame(
            [100_000_000.0, 100_000_000.0, 100_000_000.0],
            app(HistoricalForecastService::class)->monthlyRevenue($run, excludeOpportunityRevenue: true)
        );

        // Tanpa pipeline OPEN, forecast gabungan = run-rate saja (100 jt), bukan 600 jt.
        $totals = app(CombinedForecastService::class)->simulate($run, 7);
        $this->assertEqualsWithDelta(100_000_000, array_sum($totals) / count($totals), 1);
    }

    public function test_mape_skips_periods_with_zero_actual(): void
    {
        $metrics = app(ForecastEvaluationService::class)->evaluate([100.0, 50.0], [0.0, 100.0]);

        $this->assertEquals(50.0, $metrics['mape']);
    }

    public function test_historical_backtest_reports_baselines_and_is_reproducible(): void
    {
        $values = [100, 120, 90, 110, 130, 95, 105, 125, 115, 100];
        foreach ($values as $i => $value) {
            $this->paid(Carbon::create(2025, 3 + $i, 10)->toDateString(), $value * 1_000_000);
        }

        $run = $this->makeRun(['forecast_type' => ForecastType::HISTORICAL->value, 'historical_start_date' => '2025-01-01']);
        $service = app(ForecastEvaluationService::class);

        $first = $service->historicalBacktest($run, 4);
        $second = $service->historicalBacktest($run, 4);

        $this->assertSame($first['metrics'], $second['metrics']);
        $this->assertArrayHasKey('naive', $first['baselines']);
        $this->assertArrayHasKey('moving_average_3', $first['baselines']);
        $this->assertArrayHasKey('monte_carlo_beats_best_baseline', $first['comparison']);
        $this->assertCount(4, $first['periods']);
    }

    public function test_pipeline_backtest_uses_stage_at_snapshot_date_and_actual_pipeline_revenue(): void
    {
        // Data latih: deal tertutup sebelum Desember 2025.
        for ($i = 0; $i < 5; $i++) {
            $this->closedOpportunity('WON', 'CLOSING', '2025-06-01');
            $this->closedOpportunity('LOST', 'NEGOTIATION', '2025-06-01');
        }

        // Pipeline Desember 2025: dibuat November, saat 1 Des masih di NEGOTIATION,
        // lalu menang di 20 Des dan dibayar.
        $deal = Opportunity::factory()->create($this->owner() + [
            'stage' => 'CLOSING',
            'status' => OpportunityStatus::WON->value,
            'probability' => 100,
            'value' => 1_000_000_000,
            'closing_date' => '2025-12-20',
            'expected_close_date' => '2025-12-20',
            'actual_closing_date' => '2025-12-20',
        ]);
        $deal->forceFill(['created_at' => '2025-11-01 09:00:00'])->saveQuietly();
        OpportunityStageHistory::create([
            'opportunity_id' => $deal->id,
            'previous_stage' => 'PROPOSAL',
            'current_stage' => 'NEGOTIATION',
            'previous_probability' => 50,
            'current_probability' => 70,
            'changed_at' => '2025-11-15 09:00:00',
        ]);
        OpportunityStageHistory::create([
            'opportunity_id' => $deal->id,
            'previous_stage' => 'NEGOTIATION',
            'current_stage' => 'CLOSING',
            'previous_probability' => 70,
            'current_probability' => 90,
            'changed_at' => '2025-12-10 09:00:00',
        ]);
        $this->paid('2025-12-22', 1_000_000_000, $deal->id);

        $result = app(ForecastEvaluationService::class)->pipelineBacktest($this->makeRun(), 1);
        $period = $result['periods'][0];

        $this->assertSame('OPPORTUNITY_MONTE_CARLO', $result['method']);
        $this->assertSame('2025-12', $period['period']);
        $this->assertSame(1, $period['opportunity_count']);
        $this->assertEquals(1_000_000_000, $period['actual']);
        // Stage NEGOTIATION pada 1 Des: probabilitas empiris 5/10 = 50% -> ~500 jt.
        $this->assertEqualsWithDelta(500_000_000, $period['forecast'], 50_000_000);
        // Baseline probabilitas default NEGOTIATION = 70% -> 700 jt.
        $this->assertEquals(700_000_000, $period['baseline_forecast']);
        $this->assertArrayHasKey('default_stage_probability', $result['baselines']);
    }

    public function test_backtest_endpoint_picks_pipeline_method_for_opportunity_runs(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->closedOpportunity('WON', 'CLOSING', '2025-06-01');
        }
        $deal = Opportunity::factory()->create($this->owner() + [
            'stage' => 'PROPOSAL',
            'status' => 'OPEN',
            'value' => 300_000_000,
            'closing_date' => '2025-12-20',
            'expected_close_date' => '2025-12-20',
        ]);
        $deal->forceFill(['created_at' => '2025-11-01 09:00:00'])->saveQuietly();

        $run = $this->makeRun();

        $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecast-runs/{$run->id}/backtest?periods=1")
            ->assertOk()
            ->assertJsonPath('data.method', 'OPPORTUNITY_MONTE_CARLO');

        $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecast-runs/{$run->id}/backtest?periods=1&method=historical")
            ->assertStatus(422);
    }
}
