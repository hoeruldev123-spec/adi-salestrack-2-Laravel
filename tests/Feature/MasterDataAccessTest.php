<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\MasterPrincipal;
use App\Models\Product;
use App\Models\Role as RoleModel;
use App\Models\SalesTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

/**
 * Master data (produk, principal, pelanggan) dan pengguna hanya dikelola Admin.
 * Sales dan Manager Sales tetap dapat membacanya untuk mengisi form dan filter.
 */
class MasterDataAccessTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private function roleId(string $role): int
    {
        return RoleModel::firstOrCreate(['name' => $role], ['description' => $role])->id;
    }

    public function test_admin_can_create_and_update_principal_and_product(): void
    {
        $admin = $this->actor(Role::ADMIN->value);

        $principalId = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/principals', ['name' => 'Principal Baru', 'code' => 'PB01'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/principals/{$principalId}", ['name' => 'Principal Update'])
            ->assertOk();

        $productId = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/products', [
                'principal_id' => $principalId,
                'name' => 'Switch 48 Port',
                'type' => 'PRODUCT',
                'price' => 15000000,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/products/{$productId}", ['name' => 'Switch 48 Port PoE'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Switch 48 Port PoE');
    }

    public function test_admin_company_is_verified_immediately(): void
    {
        $admin = $this->actor(Role::ADMIN->value);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/companies', ['name' => 'PT Sumber Makmur'])
            ->assertCreated()
            ->assertJsonPath('data.verification_status', 'VERIFIED')
            ->assertJsonPath('data.verified_by', $admin->id);
    }

    public function test_manager_cannot_edit_admin_or_other_manager(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $admin = $this->actor(Role::ADMIN->value);
        $otherManager = $this->actor(Role::SALES_MANAGER->value);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$admin->id}", ['status' => 'INACTIVE'])
            ->assertForbidden();

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$otherManager->id}", ['status' => 'INACTIVE'])
            ->assertForbidden();

        $this->assertSame('ACTIVE', $admin->fresh()->status);
    }

    public function test_manager_cannot_deactivate_self(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$manager->id}", ['status' => 'INACTIVE'])
            ->assertStatus(422);
    }

    public function test_duplicate_company_name_is_rejected(): void
    {
        Company::factory()->create(['name' => 'PT ABC']);
        $admin = $this->actor(Role::ADMIN->value);

        foreach (['PT. ABC', 'pt abc', 'ABC', 'PT.ABC Tbk'] as $name) {
            $this->actingAs($admin, 'sanctum')
                ->postJson('/api/v1/companies', ['name' => $name])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['name'], 'errors');
        }

        $this->assertSame(1, Company::count());
    }

    public function test_duplicate_npwp_is_rejected(): void
    {
        Company::factory()->create(['name' => 'PT Satu', 'npwp' => '012345678901000']);

        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum')
            ->postJson('/api/v1/companies', ['name' => 'PT Dua', 'npwp' => '01.234.567.8-901.000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['npwp'], 'errors');
    }

    public function test_duplicates_endpoint_returns_similar_companies(): void
    {
        Company::factory()->create(['name' => 'PT ABC']);
        Company::factory()->create(['name' => 'CV Lain']);

        $this->actingAs($this->actor(Role::SALES->value), 'sanctum')
            ->getJson('/api/v1/companies/duplicates?name=PT.%20ABC')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'PT ABC');
    }

    public function test_sales_cannot_delete_or_verify_company(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $company = Company::factory()->create(Company::ownershipAttributes($sales));

        $this->actingAs($sales, 'sanctum')->deleteJson("/api/v1/companies/{$company->id}")->assertForbidden();
        $this->actingAs($sales, 'sanctum')->postJson("/api/v1/companies/{$company->id}/verify")->assertForbidden();
    }

    public function test_companies_can_be_filtered_by_verification_status(): void
    {
        $sales = $this->actor(Role::SALES->value);
        Company::factory()->create(Company::ownershipAttributes($sales));
        Company::factory()->count(2)->create();

        $this->actingAs($this->actor(Role::SALES_MANAGER->value), 'sanctum')
            ->getJson('/api/v1/companies?verification_status=UNVERIFIED')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_opportunity_client_name_reuses_existing_company(): void
    {
        $existing = Company::factory()->create(['name' => 'PT ABC']);
        $sales = $this->actor(Role::SALES->value);

        $resolved = Company::resolveByName('PT. ABC', $sales);
        $this->assertSame($existing->id, $resolved->id);

        $new = Company::resolveByName('PT Klien Baru', $sales);
        $this->assertSame('UNVERIFIED', $new->verification_status);
        $this->assertSame($sales->id, $new->created_by);
    }

    public function test_only_admin_can_manage_master_data(): void
    {
        $principal = MasterPrincipal::factory()->create();
        $product = Product::factory()->create(['principal_id' => $principal->id]);
        $company = Company::factory()->create(['verification_status' => 'UNVERIFIED']);

        foreach ([Role::SALES->value, Role::SALES_MANAGER->value] as $role) {
            $this->actingAs($this->actor($role), 'sanctum');

            $this->postJson('/api/v1/products', ['principal_id' => $principal->id, 'name' => 'X', 'type' => 'PRODUCT', 'price' => 1])->assertForbidden();
            $this->putJson("/api/v1/products/{$product->id}", ['name' => 'X'])->assertForbidden();
            $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
            $this->postJson('/api/v1/principals', ['name' => 'X'])->assertForbidden();
            $this->deleteJson("/api/v1/principals/{$principal->id}")->assertForbidden();
            $this->postJson('/api/v1/companies', ['name' => 'PT X'])->assertForbidden();
            $this->putJson("/api/v1/companies/{$company->id}", ['phone' => '0811'])->assertForbidden();
            $this->postJson("/api/v1/companies/{$company->id}/verify")->assertForbidden();
            $this->deleteJson("/api/v1/companies/{$company->id}")->assertForbidden();

            $this->getJson('/api/v1/products')->assertOk();
            $this->getJson('/api/v1/companies')->assertOk();
        }

        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum')
            ->postJson("/api/v1/companies/{$company->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'VERIFIED');
    }

    public function test_only_admin_can_manage_users(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $payload = [
            'name' => 'Sales Baru',
            'email' => 'sales.baru@example.com',
            'password' => 'password123',
            'role_id' => $this->roleId(Role::SALES->value),
        ];

        $this->actingAs($this->actor(Role::SALES_MANAGER->value), 'sanctum');
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', $payload)->assertForbidden();
        $this->putJson("/api/v1/users/{$sales->id}", ['status' => 'INACTIVE'])->assertForbidden();
        $this->deleteJson("/api/v1/users/{$sales->id}")->assertForbidden();

        $sales->createToken('test');
        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum');
        $this->postJson('/api/v1/users', $payload)->assertCreated();
        $this->putJson("/api/v1/users/{$sales->id}", ['status' => 'INACTIVE'])->assertOk();
        $this->assertSame(0, $sales->tokens()->count());
        $this->deleteJson("/api/v1/users/{$sales->id}")->assertOk();
    }

    public function test_user_with_transactions_cannot_be_deleted(): void
    {
        $sales = $this->actor(Role::SALES->value);
        SalesTransaction::factory()->create(['user_id' => $sales->id, 'opportunity_id' => null]);

        $this->actingAs($this->actor(Role::ADMIN->value), 'sanctum')
            ->deleteJson("/api/v1/users/{$sales->id}")
            ->assertStatus(422);

        $this->assertDatabaseCount('sales_transactions', 1);
    }
}
