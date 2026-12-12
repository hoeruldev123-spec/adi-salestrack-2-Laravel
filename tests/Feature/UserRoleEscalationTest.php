<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Role as RoleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class UserRoleEscalationTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_sales_cannot_promote_own_role_to_admin(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $adminRole = RoleModel::firstOrCreate(['name' => Role::ADMIN->value], ['description' => 'ADMIN']);

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['role_id' => $adminRole->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role_id'], 'errors');

        $this->assertNotSame($adminRole->id, $sales->fresh()->role_id);
    }

    public function test_sales_cannot_change_own_status(): void
    {
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['status' => 'INACTIVE'])
            ->assertStatus(422);
    }

    public function test_sales_can_still_update_own_name(): void
    {
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['name' => 'Nama Baru'])
            ->assertOk();

        $this->assertSame('Nama Baru', $sales->fresh()->name);
    }

    public function test_manager_cannot_change_role_of_other_user(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $sales = $this->actor(Role::SALES->value);
        $adminRole = RoleModel::firstOrCreate(['name' => Role::ADMIN->value], ['description' => 'ADMIN']);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['role_id' => $adminRole->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role_id'], 'errors');

        $this->assertNotSame($adminRole->id, $sales->fresh()->role_id);
    }

    public function test_admin_can_change_user_role(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $sales = $this->actor(Role::SALES->value);
        $managerRole = RoleModel::firstOrCreate(['name' => Role::SALES_MANAGER->value], ['description' => 'SALES_MANAGER']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['role_id' => $managerRole->id])
            ->assertOk();

        $this->assertSame($managerRole->id, $sales->fresh()->role_id);
    }
}
