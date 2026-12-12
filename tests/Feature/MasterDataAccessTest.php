<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\MasterPrincipal;
use App\Models\Product;
use App\Models\Role as RoleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

/**
 * Pembagian wewenang master data:
 * - SALES_MANAGER: tambah/ubah product, principal, company, price list;
 *   buat & nonaktifkan akun SALES saja. Hapus tetap khusus ADMIN.
 * - SALES: tambah company (prospek, belum diverifikasi), ubah company milik
 *   sendiri selama belum diverifikasi, tidak bisa menghapus.
 */
class MasterDataAccessTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private function roleId(string $role): int
    {
        return RoleModel::firstOrCreate(['name' => $role], ['description' => $role])->id;
    }

    // ---------- Sales Manager: master data ----------

    public function test_manager_can_create_and_update_principal_and_product(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);

        $principalId = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/principals', ['name' => 'Principal Baru', 'code' => 'PB01'])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/principals/{$principalId}", ['name' => 'Principal Update'])
            ->assertOk();

        $productId = $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/products', [
                'principal_id' => $principalId,
                'name' => 'Switch 48 Port',
                'type' => 'PRODUCT',
                'price' => 15000000,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/products/{$productId}", ['name' => 'Switch 48 Port PoE'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Switch 48 Port PoE');
    }

    public function test_manager_cannot_delete_master_data(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $principal = MasterPrincipal::factory()->create();
        $product = Product::factory()->create(['principal_id' => $principal->id]);
        $company = Company::factory()->create();

        $this->actingAs($manager, 'sanctum')->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
        $this->actingAs($manager, 'sanctum')->deleteJson("/api/v1/principals/{$principal->id}")->assertForbidden();
        $this->actingAs($manager, 'sanctum')->deleteJson("/api/v1/companies/{$company->id}")->assertForbidden();
    }

    public function test_manager_company_is_verified_immediately(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/companies', ['name' => 'PT Sumber Makmur'])
            ->assertCreated()
            ->assertJsonPath('data.verification_status', 'VERIFIED')
            ->assertJsonPath('data.verified_by', $manager->id);
    }

    public function test_sales_and_management_cannot_create_product(): void
    {
        $principal = MasterPrincipal::factory()->create();

        foreach ([Role::SALES->value, Role::MANAGEMENT->value] as $role) {
            $this->actingAs($this->actor($role), 'sanctum')
                ->postJson('/api/v1/products', [
                    'principal_id' => $principal->id,
                    'name' => 'X',
                    'type' => 'PRODUCT',
                    'price' => 1,
                ])
                ->assertForbidden();
        }
    }

    // ---------- Sales Manager: users ----------

    public function test_manager_can_create_sales_account(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);

        $this->actingAs($manager, 'sanctum')
            ->postJson('/api/v1/users', [
                'name' => 'Sales Baru',
                'email' => 'sales.baru@example.com',
                'password' => 'password123',
                'role_id' => $this->roleId(Role::SALES->value),
            ])
            ->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'sales.baru@example.com']);
    }

    public function test_manager_cannot_create_admin_or_manager_account(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $this->roleId(Role::SALES->value);

        foreach ([Role::ADMIN->value, Role::SALES_MANAGER->value, Role::MANAGEMENT->value] as $i => $role) {
            $this->actingAs($manager, 'sanctum')
                ->postJson('/api/v1/users', [
                    'name' => 'Nakal',
                    'email' => "nakal{$i}@example.com",
                    'password' => 'password123',
                    'role_id' => $this->roleId($role),
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['role_id'], 'errors');
        }

        $this->assertDatabaseMissing('users', ['name' => 'Nakal']);
    }

    public function test_manager_can_deactivate_sales_and_tokens_are_revoked(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $sales = $this->actor(Role::SALES->value);
        $sales->createToken('test');

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['status' => 'INACTIVE'])
            ->assertOk()
            ->assertJsonPath('data.status', 'INACTIVE');

        $this->assertSame(0, $sales->tokens()->count());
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

    public function test_manager_cannot_reset_sales_password_or_delete_user(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$sales->id}", ['password' => 'gantipassword'])
            ->assertStatus(422);

        $this->actingAs($manager, 'sanctum')
            ->deleteJson("/api/v1/users/{$sales->id}")
            ->assertForbidden();
    }

    public function test_manager_cannot_deactivate_self(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);

        $this->actingAs($manager, 'sanctum')
            ->putJson("/api/v1/users/{$manager->id}", ['status' => 'INACTIVE'])
            ->assertStatus(422);
    }

    // ---------- Sales: company baru ----------

    public function test_sales_can_create_unverified_company(): void
    {
        $sales = $this->actor(Role::SALES->value);

        $this->actingAs($sales, 'sanctum')
            ->postJson('/api/v1/companies', ['name' => 'PT Prospek Baru', 'npwp' => '01.234.567.8-901.000'])
            ->assertCreated()
            ->assertJsonPath('data.verification_status', 'UNVERIFIED')
            ->assertJsonPath('data.created_by', $sales->id)
            ->assertJsonPath('data.npwp', '012345678901000');
    }

    public function test_sales_cannot_set_company_status(): void
    {
        $this->actingAs($this->actor(Role::SALES->value), 'sanctum')
            ->postJson('/api/v1/companies', ['name' => 'PT Baru', 'status' => 'INACTIVE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status'], 'errors');
    }

    public function test_duplicate_company_name_is_rejected(): void
    {
        Company::factory()->create(['name' => 'PT ABC']);
        $sales = $this->actor(Role::SALES->value);

        foreach (['PT. ABC', 'pt abc', 'ABC', 'PT.ABC Tbk'] as $name) {
            $this->actingAs($sales, 'sanctum')
                ->postJson('/api/v1/companies', ['name' => $name])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['name'], 'errors');
        }

        $this->assertSame(1, Company::count());
    }

    public function test_duplicate_npwp_is_rejected(): void
    {
        Company::factory()->create(['name' => 'PT Satu', 'npwp' => '012345678901000']);

        $this->actingAs($this->actor(Role::SALES->value), 'sanctum')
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

    public function test_sales_can_edit_own_unverified_company_only(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $otherSales = $this->actor(Role::SALES->value);

        $mine = Company::factory()->create(Company::ownershipAttributes($sales) + ['name' => 'PT Milik Saya']);
        $theirs = Company::factory()->create(Company::ownershipAttributes($otherSales) + ['name' => 'PT Milik Dia']);
        $verified = Company::factory()->create(['name' => 'PT Lama']);

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/companies/{$mine->id}", ['phone' => '0811'])
            ->assertOk();

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/companies/{$theirs->id}", ['phone' => '0811'])
            ->assertForbidden();

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/companies/{$verified->id}", ['phone' => '0811'])
            ->assertForbidden();
    }

    public function test_sales_cannot_delete_or_verify_company(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $company = Company::factory()->create(Company::ownershipAttributes($sales));

        $this->actingAs($sales, 'sanctum')->deleteJson("/api/v1/companies/{$company->id}")->assertForbidden();
        $this->actingAs($sales, 'sanctum')->postJson("/api/v1/companies/{$company->id}/verify")->assertForbidden();
    }

    public function test_manager_can_verify_company_and_sales_loses_edit_right(): void
    {
        $sales = $this->actor(Role::SALES->value);
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $company = Company::factory()->create(Company::ownershipAttributes($sales));

        $this->actingAs($manager, 'sanctum')
            ->postJson("/api/v1/companies/{$company->id}/verify")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'VERIFIED')
            ->assertJsonPath('data.verified_by', $manager->id);

        $this->actingAs($sales, 'sanctum')
            ->putJson("/api/v1/companies/{$company->id}", ['phone' => '0811'])
            ->assertForbidden();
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
}
