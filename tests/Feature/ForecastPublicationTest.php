<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ForecastRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class ForecastPublicationTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private User $manager;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = $this->actor(Role::SALES_MANAGER->value);
        $this->sales = $this->actor(Role::SALES->value);
    }

    private function makeRun(string $name = 'Proyeksi 2027', string $status = 'COMPLETED', float $mean = 900): ForecastRun
    {
        $run = ForecastRun::create([
            'name' => $name,
            'forecast_type' => 'HISTORICAL',
            'forecast_scope' => 'ALL',
            'period_start' => '2027-01-01',
            'period_end' => '2027-12-31',
            'historical_start_date' => '2020-01-01',
            'historical_end_date' => '2025-09-30',
            'forecast_start_date' => '2027-01-01',
            'forecast_end_date' => '2027-12-31',
            'simulation_count' => 1000,
            'status' => $status,
            'created_by' => $this->manager->id,
        ]);

        if ($status === 'COMPLETED') {
            $run->result()->create([
                'minimum' => 100, 'maximum' => 2000, 'mean' => $mean, 'median' => 850,
                'p10' => 500, 'p25' => 700, 'p50' => 850, 'p75' => 1100, 'p90' => 1400, 'p95' => 1500,
            ]);
        }

        return $run;
    }

    public function test_only_manager_can_publish_completed_run(): void
    {
        $run = $this->makeRun();

        foreach ([$this->sales, $this->actor(Role::ADMIN->value)] as $user) {
            $this->actingAs($user, 'sanctum')->postJson("/api/v1/forecasting/{$run->id}/publish")->assertForbidden();
        }

        $this->actingAs($this->manager, 'sanctum');
        $running = $this->makeRun('Masih jalan', 'RUNNING');
        $this->postJson("/api/v1/forecasting/{$running->id}/publish")->assertStatus(422);

        $this->postJson("/api/v1/forecasting/{$run->id}/publish")
            ->assertOk()
            ->assertJsonPath('data.publisher.id', $this->manager->id);
        $this->assertTrue($run->fresh()->isPublished());

        $this->deleteJson("/api/v1/forecasting/{$run->id}")->assertStatus(422);
        $this->deleteJson("/api/v1/forecasting/{$run->id}/publish")->assertOk()->assertJsonPath('data.published_at', null);
        $this->deleteJson("/api/v1/forecasting/{$run->id}")->assertOk();
    }

    public function test_sales_sees_published_results_only(): void
    {
        $published = $this->makeRun('Terbit', mean: 900);
        $published->update(['published_at' => now(), 'published_by' => $this->manager->id]);
        $draft = $this->makeRun('Draf', mean: 1200);

        $this->actingAs($this->sales, 'sanctum');
        $this->getJson('/api/v1/published-forecasts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Terbit')
            ->assertJsonPath('data.0.p50', 850);
        $this->getJson("/api/v1/published-forecasts/{$published->id}")
            ->assertOk()
            ->assertJsonPath('data.forecast.p90', 1400)
            ->assertJsonMissingPath('data.forecast.opportunities');
        $this->getJson("/api/v1/published-forecasts/{$draft->id}")->assertNotFound();
        $this->getJson('/api/v1/analytics/dashboard')->assertJsonPath('data.forecast_revenue', 900);

        foreach (['forecasting', "forecasting/{$published->id}", 'forecast-runs', "forecast-runs/{$published->id}/results", "forecast-runs/{$published->id}/evaluate", 'recommendations'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertForbidden();
        }

        $this->actingAs($this->manager, 'sanctum');
        $this->getJson('/api/v1/published-forecasts')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/analytics/dashboard')->assertJsonPath('data.forecast_revenue', 1200);
    }

    public function test_admin_has_no_access_to_forecasts(): void
    {
        $run = $this->makeRun();
        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum');

        foreach (['published-forecasts', 'forecasting', 'forecasting/configuration', "forecast-runs/{$run->id}", "forecast-runs/{$run->id}/backtest", "reports/forecast/{$run->id}", 'recommendations'] as $path) {
            $this->getJson("/api/v1/{$path}")->assertForbidden();
        }
        $this->postJson('/api/v1/forecast-runs', [])->assertForbidden();
        $this->getJson('/api/v1/analytics/dashboard')->assertOk()->assertJsonPath('data.forecast_revenue', null);
    }

    public function test_forecast_report_is_for_manager_only(): void
    {
        $run = $this->makeRun();

        $this->actingAs($this->sales, 'sanctum')->getJson("/api/v1/reports/forecast/{$run->id}")->assertForbidden();

        $this->actingAs($this->manager, 'sanctum')
            ->getJson("/api/v1/reports/forecast/{$run->id}")
            ->assertOk()
            ->assertJsonPath('data.forecast.p50', 850)
            ->assertJsonCount(12, 'data.periods');
        $csv = $this->get("/api/v1/reports/forecast/{$run->id}/export")->assertOk()->getContent();
        $this->assertStringContainsString('periode,prediksi,realisasi', $csv);
    }
}
