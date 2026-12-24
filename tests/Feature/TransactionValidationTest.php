<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class TransactionValidationTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private User $sales;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sales = $this->actor(Role::SALES->value);
        $this->manager = $this->actor(Role::SALES_MANAGER->value);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'company_id' => Company::factory()->create()->id,
            'transaction_date' => '2025-06-10',
            'status' => 'PAID',
            'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 2, 'unit_price' => 5_000_000]],
        ];
    }

    private function transaction(array $extra = []): SalesTransaction
    {
        return SalesTransaction::factory()->create($extra + [
            'user_id' => $this->sales->id,
            'opportunity_id' => null,
            'transaction_date' => '2025-06-10',
            'total_amount' => 10_000_000,
            'validation_status' => 'PENDING',
        ]);
    }

    private function validateAs(User $user, array $ids, string $decision = 'VALIDATED', ?string $reason = null)
    {
        return $this->actingAs($user, 'sanctum')->postJson('/api/v1/transactions/validate', [
            'ids' => $ids, 'decision' => $decision, 'reason' => $reason,
        ]);
    }

    public function test_only_sales_can_input_and_result_waits_for_validation(): void
    {
        foreach ([$this->manager, $this->actor(Role::ADMIN->value)] as $user) {
            $this->actingAs($user, 'sanctum')->postJson('/api/v1/transactions', $this->payload())->assertForbidden();
        }

        $this->actingAs($this->sales, 'sanctum')
            ->postJson('/api/v1/transactions', $this->payload(['user_id' => $this->manager->id, 'validation_status' => 'VALIDATED']))
            ->assertCreated()
            ->assertJsonPath('data.validation_status', 'PENDING')
            ->assertJsonPath('data.validation_label', 'Menunggu Validasi')
            ->assertJsonPath('data.sales.id', $this->sales->id)
            ->assertJsonPath('data.total_amount', 10_000_000);
    }

    public function test_sales_can_edit_and_delete_own_transaction_before_validation(): void
    {
        $transaction = $this->transaction(['validation_status' => 'REJECTED', 'validation_note' => 'Tanggal salah']);
        $this->actingAs($this->sales, 'sanctum');

        $this->putJson("/api/v1/transactions/{$transaction->id}", ['transaction_date' => '2025-06-12'])
            ->assertOk()
            ->assertJsonPath('data.validation_status', 'PENDING')
            ->assertJsonPath('data.validation_note', null);

        $this->actingAs($this->actor(Role::SALES->value), 'sanctum')
            ->putJson("/api/v1/transactions/{$transaction->id}", ['transaction_date' => '2025-06-13'])
            ->assertForbidden();

        $this->actingAs($this->sales, 'sanctum')->deleteJson("/api/v1/transactions/{$transaction->id}")->assertOk();
    }

    public function test_validated_transaction_is_locked(): void
    {
        $transaction = $this->transaction(['validation_status' => 'VALIDATED']);
        $this->actingAs($this->sales, 'sanctum');

        $this->putJson("/api/v1/transactions/{$transaction->id}", ['transaction_date' => '2025-06-12'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Transaksi sudah divalidasi sehingga tidak dapat diubah atau dihapus.');
        $this->deleteJson("/api/v1/transactions/{$transaction->id}")->assertForbidden();
    }

    public function test_only_manager_can_validate(): void
    {
        $transaction = $this->transaction();

        $this->validateAs($this->sales, [$transaction->id])->assertForbidden();
        $this->validateAs($this->actor(Role::ADMIN->value), [$transaction->id])->assertForbidden();

        $this->validateAs($this->manager, [$transaction->id])->assertOk()->assertJsonPath('data.processed', 1);
        $transaction->refresh();
        $this->assertTrue($transaction->isValidated());
        $this->assertSame($this->manager->id, $transaction->validated_by);
        $this->assertNotNull($transaction->validated_at);
    }

    public function test_rejection_requires_reason_and_only_processes_pending(): void
    {
        $pending = $this->transaction();
        $paid = $this->transaction(['validation_status' => 'VALIDATED']);
        $unpaid = $this->transaction(['validation_status' => 'VALIDATED', 'status' => 'UNPAID']);

        $this->validateAs($this->manager, [$pending->id], 'REJECTED')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason'], 'errors');

        $this->validateAs($this->manager, [$pending->id, $paid->id, $unpaid->id], 'REJECTED', 'Nilai tidak sesuai')
            ->assertOk()
            ->assertJsonPath('data.processed', 2)
            ->assertJsonPath('data.skipped', 1);

        $this->assertSame('Nilai tidak sesuai', $pending->fresh()->validation_note);
        $this->assertSame('VALIDATED', $paid->fresh()->validation_status);
        // Transaksi belum dibayar boleh dikembalikan agar Sales dapat memperbaruinya.
        $this->assertSame('REJECTED', $unpaid->fresh()->validation_status);
    }

    public function test_opportunity_becomes_won_only_after_validation(): void
    {
        $opportunity = Opportunity::factory()->create(['user_id' => $this->sales->id, 'status' => 'OPEN']);

        $id = $this->actingAs($this->sales, 'sanctum')
            ->postJson('/api/v1/transactions', $this->payload(['opportunity_id' => $opportunity->id]))
            ->assertCreated()
            ->json('data.id');
        $this->assertSame('OPEN', $opportunity->fresh()->status);

        $this->validateAs($this->manager, [$id])->assertOk();
        $this->assertSame('WON', $opportunity->fresh()->status);
        $this->assertDatabaseHas('opportunity_logs', [
            'opportunity_id' => $opportunity->id, 'field_name' => 'status', 'old_value' => 'OPEN', 'new_value' => 'WON',
        ]);
    }

    public function test_sales_cannot_link_opportunity_of_another_sales(): void
    {
        $opportunity = Opportunity::factory()->create(['user_id' => $this->actor(Role::SALES->value)->id]);

        $this->actingAs($this->sales, 'sanctum')
            ->postJson('/api/v1/transactions', $this->payload(['opportunity_id' => $opportunity->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['opportunity_id'], 'errors');
    }

    public function test_only_validated_transactions_are_counted_on_dashboard(): void
    {
        $this->transaction(['validation_status' => 'VALIDATED']);
        $pending = $this->transaction();
        $this->transaction(['validation_status' => 'REJECTED']);

        $revenue = fn () => $this->actingAs($this->manager, 'sanctum')
            ->getJson('/api/v1/analytics/dashboard?year=2025')->assertOk()->json('data.total_revenue');

        $this->assertEquals(10_000_000, $revenue());
        $this->validateAs($this->manager, [$pending->id])->assertOk();
        $this->assertEquals(20_000_000, $revenue());

        $this->getJson('/api/v1/transactions?validation_status=REJECTED')->assertOk()->assertJsonCount(1, 'data');
    }
}
