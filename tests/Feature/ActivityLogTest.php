<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\UserActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_only_admin_can_view_activity_logs(): void
    {
        $this->getJson('/api/v1/activity-logs')->assertUnauthorized();

        $admin = $this->actor(Role::ADMIN->value);
        $others = [$this->actor(Role::SALES->value), $this->actor(Role::SALES_MANAGER->value)];

        foreach ($others as $user) {
            $this->actingAs($user, 'sanctum')
                ->getJson('/api/v1/activity-logs')
                ->assertForbidden();
        }

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/activity-logs')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_login_and_logout_are_recorded(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $sales->update(['password' => 'password123']);

        $token = $this->postJson('/api/v1/auth/login', ['email' => $sales->email, 'password' => 'password123'])
            ->assertOk()
            ->json('data.token');
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertSame(['LOGIN', 'LOGOUT'], UserActivityLog::orderBy('id')->pluck('action')->all());
        $this->assertSame([$sales->id, $sales->id], UserActivityLog::pluck('user_id')->all());
    }

    public function test_master_data_changes_are_recorded_and_filterable(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $this->actingAs($admin, 'sanctum');

        $id = $this->postJson('/api/v1/companies', ['name' => 'PT Baru'])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/companies/{$id}", ['phone' => '0811'])->assertOk();
        $this->postJson('/api/v1/principals', ['name' => 'Principal Baru'])->assertCreated();

        $this->getJson('/api/v1/activity-logs')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.module', 'Principal')
            ->assertJsonPath('data.0.user.id', $admin->id)
            ->assertJsonPath('data.0.user.role', 'ADMIN');

        $this->getJson('/api/v1/activity-logs?module=Pelanggan&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.description', 'Mengubah pelanggan: PT Baru');

        $this->getJson('/api/v1/activity-logs?user_id='.($admin->id + 1))->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/activity-logs?to='.now()->subDay()->toDateString())->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/activity-logs/modules')->assertJsonPath('data', ['Pelanggan', 'Principal']);
    }

    public function test_active_sales_users_endpoint(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $active = $this->actor(Role::SALES->value);
        $inactive = $this->actor(Role::SALES->value);
        $inactive->update(['status' => 'INACTIVE']);
        $this->actor(Role::ADMIN->value);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/users/sales')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_active_sales_users_endpoint_is_forbidden_for_sales(): void
    {
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($sales, 'sanctum')
            ->getJson('/api/v1/users/sales')
            ->assertForbidden();
    }
}
