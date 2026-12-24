<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class SystemSettingTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private const VALUES = [
        'company_name' => 'PT Uji Coba',
        'company_address' => 'Jakarta',
        'session_hours' => 3,
        'remember_days' => 7,
        'import_max_rows' => 500,
    ];

    public function test_only_admin_can_view_and_change_settings(): void
    {
        foreach ([Role::SALES, Role::SALES_MANAGER] as $role) {
            $this->actingAs($this->actor($role->value), 'sanctum');
            $this->getJson('/api/v1/settings')->assertForbidden();
            $this->putJson('/api/v1/settings', self::VALUES)->assertForbidden();
        }

        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum');
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonPath('data.session_hours', 12);
        $this->putJson('/api/v1/settings', self::VALUES)->assertOk()->assertJsonPath('data', self::VALUES);
        $this->putJson('/api/v1/settings', ['session_hours' => 0] + self::VALUES)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['session_hours'], 'errors');
        $this->assertDatabaseHas('user_activity_logs', ['module' => 'Konfigurasi Sistem']);
    }

    public function test_session_length_follows_settings(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $admin->update(['password' => 'password123']);
        $this->actingAs($admin, 'sanctum')->putJson('/api/v1/settings', self::VALUES)->assertOk();

        $expiry = Carbon::parse($this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => 'password123'])
            ->assertOk()->json('data.expires_at'));

        $this->assertEqualsWithDelta(180, now()->diffInMinutes($expiry), 1);
    }
}
