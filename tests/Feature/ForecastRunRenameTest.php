<?php

namespace Tests\Feature;

use App\Enums\ForecastType;
use App\Enums\Role;
use App\Models\ForecastRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

/**
 * Forecast yang sudah selesai hanya boleh diganti namanya; parameter tetap.
 */
class ForecastRunRenameTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private function makeRun(int $ownerId): ForecastRun
    {
        return ForecastRun::create([
            'name' => 'Nama lama',
            'forecast_name' => 'Nama lama',
            'forecast_type' => ForecastType::HISTORICAL->value,
            'historical_start_date' => '2020-01-01',
            'historical_end_date' => '2025-09-30',
            'forecast_start_date' => '2027-01-01',
            'forecast_end_date' => '2027-12-31',
            'simulation_count' => 10000,
            'confidence_level' => 90,
            'status' => 'COMPLETED',
            'created_by' => $ownerId,
        ]);
    }

    public function test_manager_can_rename_but_not_change_parameters(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $run = $this->makeRun($manager->id);

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/v1/forecasting/{$run->id}", [
                'forecast_name' => 'Proyeksi 2027 (revisi nama)',
                'simulation_count' => 50,
                'forecast_start_date' => '2030-01-01',
            ])
            ->assertOk();

        $run->refresh();
        $this->assertSame('Proyeksi 2027 (revisi nama)', $run->forecast_name);
        $this->assertSame('Proyeksi 2027 (revisi nama)', $run->name);
        $this->assertSame(10000, (int) $run->simulation_count);
        $this->assertSame('2027-01-01', $run->forecastStart()->toDateString());
    }

    public function test_sales_and_management_cannot_rename(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $run = $this->makeRun($manager->id);

        foreach ([Role::SALES->value, Role::MANAGEMENT->value] as $role) {
            $this->actingAs($this->actor($role), 'sanctum')
                ->patchJson("/api/v1/forecasting/{$run->id}", ['forecast_name' => 'X'])
                ->assertForbidden();
        }
        $this->assertSame('Nama lama', $run->fresh()->forecast_name);
    }

    public function test_name_is_required(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $run = $this->makeRun($manager->id);

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/v1/forecasting/{$run->id}", ['forecast_name' => ''])
            ->assertStatus(422);
    }
}
