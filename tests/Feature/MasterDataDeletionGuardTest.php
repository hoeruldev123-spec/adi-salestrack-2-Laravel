<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\MasterPrincipal;
use App\Models\Opportunity;
use App\Models\OpportunityItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class MasterDataDeletionGuardTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    public function test_company_used_by_opportunity_cannot_be_deleted(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $opportunity = Opportunity::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/companies/{$opportunity->company_id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Klien tidak dapat dihapus karena masih digunakan pada 1 opportunity.');

        $this->assertDatabaseHas('companies', ['id' => $opportunity->company_id]);
        $this->assertDatabaseHas('opportunities', ['id' => $opportunity->id]);
    }

    public function test_unused_company_can_be_deleted(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $company = Company::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/companies/{$company->id}")
            ->assertOk();

        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    }

    public function test_principal_used_by_product_cannot_be_deleted(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $principal = MasterPrincipal::factory()->create();
        Product::factory()->create(['principal_id' => $principal->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/principals/{$principal->id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('principals', ['id' => $principal->id]);
    }

    public function test_product_used_by_opportunity_item_cannot_be_deleted(): void
    {
        $admin = $this->actor(Role::ADMIN->value);
        $item = OpportunityItem::factory()->create([
            'opportunity_id' => Opportunity::factory()->create(['user_id' => $admin->id])->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/products/{$item->product_id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Produk tidak dapat dihapus karena masih digunakan pada 1 item opportunity.');

        $this->assertDatabaseHas('products', ['id' => $item->product_id]);
    }
}
