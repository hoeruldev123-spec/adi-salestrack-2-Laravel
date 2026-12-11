<?php

namespace Tests\Feature;

use App\Enums\ForecastType;
use App\Enums\Role;
use App\Models\ForecastRun;
use App\Models\ForecastScenario;
use App\Models\Role as RoleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frontend menghapus forecast run lewat DELETE /api/v1/forecasting/{id}.
 * Route itu sebelumnya tidak ada sehingga hapus selalu gagal (405).
 */
class ForecastRunDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(Role $role): User
    {
        $model = RoleModel::firstOrCreate(['name' => $role->value], ['description' => $role->value]);

        return User::factory()->create(['role_id' => $model->id]);
    }

    private function makeRun(User $owner): ForecastRun
    {
        return ForecastRun::create([
            'name' => 'Forecast untuk dihapus',
            'forecast_type' => ForecastType::OPPORTUNITY->value,
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'simulation_count' => 1000,
            'confidence_level' => 90,
            'status' => 'COMPLETED',
            'created_by' => $owner->id,
        ]);
    }

    public function test_sales_manager_can_delete_forecast_run_via_forecasting_endpoint(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $run = $this->makeRun($manager);
        $scenario = ForecastScenario::create([
            'forecast_run_id' => $run->id,
            'name' => 'Optimis',
        ]);

        $this->actingAs($manager, 'sanctum')
            ->deleteJson("/api/v1/forecasting/{$run->id}")
            ->assertOk();

        $this->assertDatabaseMissing('forecast_runs', ['id' => $run->id]);
        $this->assertDatabaseMissing('forecast_scenarios', ['id' => $scenario->id]);
    }

    public function test_sales_manager_can_delete_run_created_by_another_user(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $run = $this->makeRun($admin);

        $this->actingAs($this->userWithRole(Role::SALES_MANAGER), 'sanctum')
            ->deleteJson("/api/v1/forecasting/{$run->id}")
            ->assertOk();

        $this->assertDatabaseMissing('forecast_runs', ['id' => $run->id]);
    }

    public function test_admin_can_delete_forecast_run_via_forecasting_endpoint(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $run = $this->makeRun($admin);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/forecasting/{$run->id}")
            ->assertOk();

        $this->assertDatabaseMissing('forecast_runs', ['id' => $run->id]);
    }

    public function test_management_and_sales_cannot_delete_forecast_run(): void
    {
        $run = $this->makeRun($this->userWithRole(Role::SALES_MANAGER));

        foreach ([Role::MANAGEMENT, Role::SALES] as $role) {
            $this->actingAs($this->userWithRole($role), 'sanctum')
                ->deleteJson("/api/v1/forecasting/{$run->id}")
                ->assertForbidden();
        }

        $this->assertDatabaseHas('forecast_runs', ['id' => $run->id]);
    }
}
