<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class ActivityListTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_requires_authentication(): void
    {
        $this->getJson('/api/v1/activities')->assertUnauthorized();
    }

    public function test_sales_only_sees_own_activities_with_opportunity_info(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $other = $this->actor(Role::SALES->value);

        $own = Opportunity::factory()->create(['user_id' => $sales->id, 'title' => 'Proyek Saya']);
        $foreign = Opportunity::factory()->create(['user_id' => $other->id]);

        Activity::factory()->create(['opportunity_id' => $own->id, 'user_id' => $sales->id, 'status' => 'OPEN']);
        Activity::factory()->create(['opportunity_id' => $foreign->id, 'user_id' => $other->id]);

        $this->actingAs($sales, 'sanctum')
            ->getJson('/api/v1/activities')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.opportunity.id', $own->id)
            ->assertJsonPath('data.0.opportunity.title', 'Proyek Saya')
            ->assertJsonPath('meta.summary.total', 1);
    }

    public function test_manager_sees_all_and_can_filter_overdue(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $sales = $this->actor(Role::SALES->value);
        $opp = Opportunity::factory()->create(['user_id' => $sales->id]);

        Activity::factory()->create(['opportunity_id' => $opp->id, 'user_id' => $sales->id, 'status' => 'OPEN', 'activity_date' => now()->subDays(3), 'due_date' => null]);
        Activity::factory()->create(['opportunity_id' => $opp->id, 'user_id' => $sales->id, 'status' => 'OPEN', 'activity_date' => now()->addDays(3), 'due_date' => null]);
        Activity::factory()->create(['opportunity_id' => $opp->id, 'user_id' => $sales->id, 'status' => 'DONE', 'activity_date' => now()->subDays(5), 'due_date' => null]);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/activities')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.summary.open', 2)
            ->assertJsonPath('meta.summary.overdue', 1)
            ->assertJsonPath('meta.summary.done', 1);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/activities?period=overdue')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
