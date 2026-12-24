<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SalesTarget;
use App\Models\SalesTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class SalesTargetTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_only_manager_can_manage_targets(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $payload = ['user_id' => $sales->id, 'year' => 2025, 'target_amount' => 100_000_000];

        foreach ([$sales, $this->actor(Role::ADMIN->value)] as $user) {
            $this->actingAs($user, 'sanctum');
            $this->getJson('/api/v1/sales-targets')->assertForbidden();
            $this->postJson('/api/v1/sales-targets', $payload)->assertForbidden();
        }

        $manager = $this->actor(Role::SALES_MANAGER->value);
        $id = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/sales-targets', $payload)
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/v1/sales-targets', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_id'], 'errors');
        $this->postJson('/api/v1/sales-targets', ['user_id' => $manager->id] + $payload)->assertStatus(422);
        $this->postJson('/api/v1/sales-targets', ['year' => 2024, 'target_amount' => 0] + $payload)->assertStatus(422);
        $this->postJson('/api/v1/sales-targets', ['year' => 2024] + $payload)->assertCreated();

        $this->putJson("/api/v1/sales-targets/{$id}", ['target_amount' => 150_000_000])->assertOk();
        $this->assertDatabaseHas('sales_targets', ['id' => $id, 'target_amount' => 150_000_000, 'created_by' => $manager->id]);
    }

    public function test_realization_and_achievement(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $first = $this->actor(Role::SALES->value);
        $second = $this->actor(Role::SALES->value);
        SalesTarget::create(['user_id' => $first->id, 'year' => 2025, 'target_amount' => 200]);

        $base = ['opportunity_id' => null, 'transaction_date' => '2025-03-01'];
        SalesTransaction::factory()->create($base + ['user_id' => $first->id, 'total_amount' => 50]);
        SalesTransaction::factory()->create($base + ['user_id' => $first->id, 'total_amount' => 70, 'validation_status' => 'PENDING']);
        SalesTransaction::factory()->create($base + ['user_id' => $second->id, 'total_amount' => 500]);

        $rows = collect($this->actingAs($manager, 'sanctum')->getJson('/api/v1/sales-targets?year=2025')->assertOk()->json('data'))
            ->keyBy('user.id');
        $this->assertEquals(25, $rows[$first->id]['achievement']);
        $this->assertEquals(50, $rows[$first->id]['realization']);
        $this->assertNull($rows[$second->id]['target_amount']);
        $this->assertNull($rows[$second->id]['achievement']);

        // Dashboard: tim hanya menghitung Sales yang memiliki target.
        $this->getJson('/api/v1/analytics/dashboard?year=2025')
            ->assertJsonPath('data.sales_target.target', 200)
            ->assertJsonPath('data.sales_target.realization', 50)
            ->assertJsonPath('data.sales_target.achievement', 25);
        $this->getJson('/api/v1/analytics/dashboard?year=2024')->assertJsonPath('data.sales_target', null);

        $this->actingAs($first, 'sanctum')->getJson('/api/v1/analytics/dashboard')
            ->assertJsonPath('data.sales_target.achievement', 25);
        $this->actingAs($second, 'sanctum')->getJson('/api/v1/analytics/dashboard')
            ->assertJsonPath('data.sales_target', null);
    }
}
