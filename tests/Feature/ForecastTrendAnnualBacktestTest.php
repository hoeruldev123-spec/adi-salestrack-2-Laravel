<?php

namespace Tests\Feature;

use App\Enums\ForecastType;
use App\Enums\Role;
use App\Models\Company;
use App\Models\ForecastRun;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionItem;
use App\Models\User;
use App\Services\Forecast\ForecastEvaluationService;
use App\Services\Forecast\MonteCarloService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

/**
 * Opsi komponen tren, backtest MAPE tahunan, dan estimasi per produk/jasa.
 */
class ForecastTrendAnnualBacktestTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private ?array $owner = null;

    private ?User $manager = null;

    private function owner(): array
    {
        return $this->owner ??= [
            'user_id' => $this->actor(Role::SALES->value)->id,
            'company_id' => Company::factory()->create()->id,
        ];
    }

    private function manager(): User
    {
        return $this->manager ??= $this->actor(Role::SALES_MANAGER->value);
    }

    /**
     * Data bulanan 2020-01..2023-12 yang naik setiap bulan, dipecah menjadi
     * item produk (80%) dan jasa (20%).
     */
    private function seedGrowingHistory(): void
    {
        $product = Product::factory()->create(['type' => 'LICENSE', 'price' => 1]);
        $service = Product::factory()->create(['type' => 'SERVICE', 'price' => 1]);

        $date = Carbon::parse('2020-01-15');
        for ($i = 0; $i < 48; $i++) {
            $amount = 100_000_000 + $i * 5_000_000 + ($i % 3) * 10_000_000;
            $trx = SalesTransaction::factory()->create($this->owner() + [
                'opportunity_id' => null,
                'transaction_date' => $date->toDateString(),
                'total_amount' => $amount,
                'status' => 'PAID',
            ]);
            $trx->items()->delete();
            foreach ([[$product, 0.8], [$service, 0.2]] as [$item, $share]) {
                SalesTransactionItem::factory()->create([
                    'sales_transaction_id' => $trx->id,
                    'product_id' => $item->id,
                    'quantity' => 1,
                    'unit_price' => $amount * $share,
                    'subtotal' => $amount * $share,
                ]);
            }
            $date->addMonth();
        }
    }

    private function makeRun(bool $trend): ForecastRun
    {
        return ForecastRun::create([
            'name' => $trend ? 'Trend' : 'Plain',
            'forecast_type' => ForecastType::HISTORICAL->value,
            'use_trend' => $trend,
            'historical_start_date' => '2020-01-01',
            'historical_end_date' => '2023-12-31',
            'forecast_start_date' => '2025-01-01',
            'forecast_end_date' => '2025-12-31',
            'simulation_count' => 2000,
            'confidence_level' => 90,
            'status' => 'COMPLETED',
            'created_by' => $this->manager()->id,
        ]);
    }

    public function test_trend_simulation_follows_a_growing_series(): void
    {
        $series = [];
        for ($i = 0; $i < 36; $i++) {
            $series[] = 100 + $i * 10 + ($i % 2) * 5;
        }
        $mc = app(MonteCarloService::class);

        $plain = $mc->calculateStatistics($mc->simulateHistorical($series, 2000, 10, 7, 12));
        $trend = $mc->calculateStatistics($mc->simulateHistoricalTrend($series, 2000, 10, 7, 48, 12));

        // Rata-rata seri = 277,5/bulan; tren pada bulan ke-48..59 sekitar 580-690/bulan.
        $this->assertGreaterThan($plain['median'] * 1.8, $trend['median']);
        $this->assertEqualsWithDelta(array_sum(array_map(fn ($m) => 100 + 10 * $m + 2.5, range(48, 59))), $trend['median'], 400);
    }

    public function test_trend_simulation_is_reproducible_with_a_seed(): void
    {
        $series = range(10, 45);
        $mc = app(MonteCarloService::class);

        $this->assertSame(
            $mc->simulateHistoricalTrend($series, 300, 10, 11, 36, 6),
            $mc->simulateHistoricalTrend($series, 300, 10, 11, 36, 6)
        );
    }

    public function test_use_trend_is_saved_from_the_run_endpoint(): void
    {
        $this->seedGrowingHistory();

        $runId = $this->actingAs($this->manager(), 'sanctum')
            ->postJson('/api/v1/forecasting/run', [
                'forecast_name' => 'Tren',
                'forecast_type' => ForecastType::HISTORICAL->value,
                'use_trend' => true,
                'historical_start_date' => '2020-01-01',
                'historical_end_date' => '2023-12-31',
                'forecast_start_date' => '2025-01-01',
                'forecast_end_date' => '2025-12-31',
                'simulation_count' => 500,
            ])
            ->assertCreated()
            ->json('data.forecast_run_id');

        $run = ForecastRun::findOrFail($runId);
        $this->assertTrue($run->use_trend);
        $this->assertSame('COMPLETED', $run->status);

        // Data terakhir 2023: rata-rata ~232 jt/bulan; tren 2025 jauh di atas itu.
        $this->assertGreaterThan(12 * 260_000_000, (float) $run->predicted_revenue);
    }

    public function test_annual_backtest_reports_mape_for_plain_and_trend_variants(): void
    {
        $this->seedGrowingHistory();
        $run = $this->makeRun(false);

        $result = app(ForecastEvaluationService::class)->annualBacktest($run, 5);

        $this->assertSame('ANNUAL_BACKTEST', $result['method']);
        $keys = array_column($result['variants'], 'key');
        $this->assertContains('plain_1y', $keys);
        $this->assertContains('trend_1y', $keys);

        foreach ($result['variants'] as $variant) {
            $this->assertIsNumeric($variant['mape']);
            $this->assertNotEmpty($variant['rows']);
        }

        $byKey = array_column($result['variants'], null, 'key');
        // Seri naik terus: tren harus lebih akurat daripada rata-rata historis biasa.
        $this->assertLessThan($byKey['plain_1y']['mape'], $byKey['trend_1y']['mape']);

        $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecast-runs/{$run->id}/backtest?method=annual")
            ->assertOk()
            ->assertJsonPath('data.method', 'ANNUAL_BACKTEST');
    }

    public function test_product_service_breakdown_splits_history_by_item_type(): void
    {
        $this->seedGrowingHistory();
        $run = $this->makeRun(true);

        $rows = $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecasting/{$run->id}/product-services")
            ->assertOk()
            ->json('data');

        $byCategory = array_column($rows, null, 'category');
        $this->assertSame(['PRODUCT', 'SERVICE'], array_keys($byCategory));

        $total = SalesTransaction::where('status', 'PAID')->sum('total_amount');
        $this->assertEqualsWithDelta($total * 0.8, $byCategory['PRODUCT']['historical_total'], 1);
        $this->assertEqualsWithDelta($total * 0.2, $byCategory['SERVICE']['historical_total'], 1);
        $this->assertGreaterThan($byCategory['SERVICE']['most_likely'], $byCategory['PRODUCT']['most_likely']);
    }

    public function test_historical_run_breaks_down_p50_by_historical_share(): void
    {
        $this->seedGrowingHistory();
        $run = $this->makeRun(false);
        \App\Models\ForecastResult::create([
            'forecast_run_id' => $run->id,
            'minimum' => 0, 'maximum' => 0, 'mean' => 1_000_000_000, 'median' => 1_000_000_000,
            'p10' => 0, 'p25' => 0, 'p50' => 1_000_000_000, 'p75' => 0, 'p90' => 0, 'p95' => 0,
        ]);

        $categories = $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecasting/{$run->id}/categories")
            ->assertOk()
            ->json('data');
        $byKey = collect($categories)->keyBy('category');
        $this->assertEqualsWithDelta(800_000_000, $byKey['LICENSE']['expected_revenue'], 1);
        $this->assertEqualsWithDelta(200_000_000, $byKey['SERVICE']['expected_revenue'], 1);

        $principals = $this->actingAs($this->manager(), 'sanctum')
            ->getJson("/api/v1/forecasting/{$run->id}/principals")
            ->assertOk()
            ->json('data');
        $this->assertNotEmpty($principals);
        $this->assertEqualsWithDelta(1_000_000_000, collect($principals)->sum('expected_revenue'), 1);
    }
}
