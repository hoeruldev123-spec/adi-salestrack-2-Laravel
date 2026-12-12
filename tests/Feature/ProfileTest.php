<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/v1/profile')->assertUnauthorized();
    }

    public function test_show_returns_own_profile(): void
    {
        $user = $this->actor(Role::ADMIN->value);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role.name', Role::ADMIN->value)
            ->assertJsonMissingPath('data.performance');
    }

    public function test_show_includes_performance_for_sales(): void
    {
        $sales = $this->actor(Role::SALES->value);
        Opportunity::factory()->won()->count(2)->create(['user_id' => $sales->id]);
        Opportunity::factory()->lost()->count(2)->create(['user_id' => $sales->id]);

        $this->actingAs($sales, 'sanctum')
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.performance.won_deals', 2)
            ->assertJsonPath('data.performance.lost_deals', 2)
            ->assertJsonPath('data.performance.win_rate', 50);
    }

    public function test_update_profile_changes_own_data(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => 'Updated Name',
                'email' => 'updated@test.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.email', 'updated@test.com');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@test.com',
        ]);
    }

    public function test_update_profile_can_change_password(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'current_password' => 'password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertOk();

        $this->assertTrue(
            Hash::check('new-secret-password', $user->fresh()->password)
        );
    }

    public function test_update_profile_validates_email(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => 'Valid Name',
                'email' => 'not-an-email',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_update_profile_rejects_duplicate_email(): void
    {
        $user = $this->actor(Role::SALES->value);
        $other = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $other->email,
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_update_profile_requires_name(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', ['email' => $user->email])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_sales_performance_ignores_other_sales_opportunities(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $other = $this->actor(Role::SALES->value);
        Opportunity::factory()->won()->count(3)->create(['user_id' => $other->id]);

        $this->actingAs($sales, 'sanctum')
            ->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.performance.total_deals', 0)
            ->assertJsonPath('data.performance.total_revenue', 0);
    }

    public static function allRoles(): array
    {
        return [
            'admin' => [Role::ADMIN->value],
            'sales manager' => [Role::SALES_MANAGER->value],
            'management' => [Role::MANAGEMENT->value],
            'sales' => [Role::SALES->value],
        ];
    }

    #[DataProvider('allRoles')]
    public function test_every_role_can_update_profile_details(string $role): void
    {
        $user = $this->actor($role);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => 'Nama Baru',
                'email' => $user->email,
                'gender' => 'FEMALE',
                'phone' => '+62 812-3456-7890',
                'position' => 'Account Executive',
                'address' => 'Jl. Sudirman No. 1, Jakarta',
                'bio' => 'Fokus pada solusi lisensi enterprise.',
                'avatar' => 'sales-wanita-48.jpg',
            ])
            ->assertOk()
            ->assertJsonPath('data.gender', 'FEMALE')
            ->assertJsonPath('data.phone', '+62 812-3456-7890')
            ->assertJsonPath('data.position', 'Account Executive')
            ->assertJsonPath('data.avatar', 'sales-wanita-48.jpg')
            ->assertJsonPath('data.role.name', $role);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'gender' => 'FEMALE',
            'address' => 'Jl. Sudirman No. 1, Jakarta',
            'bio' => 'Fokus pada solusi lisensi enterprise.',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertJsonPath('data.gender', 'FEMALE')
            ->assertJsonPath('data.avatar', 'sales-wanita-48.jpg');
    }

    #[DataProvider('allRoles')]
    public function test_profile_cannot_change_own_role_or_status(string $role): void
    {
        $user = $this->actor($role);
        $adminRole = \App\Models\Role::firstOrCreate(['name' => Role::ADMIN->value], ['description' => Role::ADMIN->value]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'role_id' => $adminRole->id,
                'status' => 'INACTIVE',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['role_id', 'status']]);

        $fresh = $user->fresh('role');
        $this->assertSame($role, $fresh->role->name);
        $this->assertSame('ACTIVE', $fresh->status);
    }

    public function test_profile_details_can_be_cleared(): void
    {
        $user = $this->actor(Role::SALES->value);
        $user->update(['phone' => '08123456789', 'bio' => 'Lama', 'avatar' => 'sales-pria-20.jpg']);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => null,
                'bio' => null,
                'avatar' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.avatar', null);
    }

    public function test_profile_validates_detail_fields(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'gender' => 'OTHER',
                'phone' => 'abc',
                'avatar' => '../../.env',
                'bio' => str_repeat('a', 1001),
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['gender', 'phone', 'avatar', 'bio']]);
    }

    public function test_change_password_requires_correct_current_password(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['current_password']]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'current_password' => 'wrong-password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['current_password']]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_change_password_requires_confirmation(): void
    {
        $user = $this->actor(Role::SALES->value);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'current_password' => 'password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_change_password_revokes_other_sessions(): void
    {
        $user = $this->actor(Role::SALES->value);
        $user->createToken('other-device');
        $current = $user->createToken('this-device');

        $this->withHeader('Authorization', 'Bearer '.$current->plainTextToken)
            ->putJson('/api/v1/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'current_password' => 'password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertOk();

        $this->assertSame(
            [$current->accessToken->id],
            $user->tokens()->pluck('id')->all()
        );
    }

    public function test_admin_can_set_gender_on_user_management(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['gender' => 'MALE', 'position' => 'Sales Executive'])
            ->assertOk()
            ->assertJsonPath('data.gender', 'MALE')
            ->assertJsonPath('data.position', 'Sales Executive');
    }
}
