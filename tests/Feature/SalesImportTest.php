<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Product;
use App\Models\SalesImport;
use App\Models\SalesTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class SalesImportTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private const HEADER = 'nomor_referensi,tanggal,pelanggan,email_sales,sku_produk,jumlah,harga_satuan,status';

    private User $admin;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->actor(Role::ADMIN->value);
        $this->sales = $this->actor(Role::SALES->value);
        $this->sales->update(['email' => 'andi@example.com']);
        Company::factory()->create(['name' => 'PT ABC']);
        Product::factory()->create(['sku' => 'LIC-01']);
        Product::factory()->create(['sku' => 'SVC-01']);
    }

    private function upload(string $path, array $lines, ?User $user = null, string $header = self::HEADER)
    {
        $file = UploadedFile::fake()->createWithContent('historis.csv', implode("\n", [$header, ...$lines]));

        return $this->actingAs($user ?? $this->admin, 'sanctum')
            ->post("/api/v1/sales-imports{$path}", ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_only_admin_can_import(): void
    {
        foreach ([$this->sales, $this->actor(Role::SALES_MANAGER->value)] as $user) {
            $this->upload('', ['A-1,2024-01-05,PT ABC,andi@example.com,LIC-01,1,1000,PAID'], $user)->assertForbidden();
            $this->upload('/preview', [], $user)->assertForbidden();
        }
    }

    public function test_wrong_format_is_rejected(): void
    {
        $this->upload('/preview', ['x,y'], header: 'nomor_referensi,tanggal')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file'], 'errors');

        $this->actingAs($this->admin, 'sanctum')
            ->post('/api/v1/sales-imports/preview', ['file' => UploadedFile::fake()->create('data.xlsx', 5)], ['Accept' => 'application/json'])
            ->assertStatus(422);
    }

    public function test_preview_separates_valid_and_invalid_rows_without_saving(): void
    {
        SalesTransaction::factory()->create(['transaction_number' => 'A-9', 'user_id' => $this->sales->id, 'opportunity_id' => null]);

        $response = $this->upload('/preview', [
            'A-1,2024-01-05,PT. ABC,andi@example.com,LIC-01,2,1000,PAID',
            'A-2,2024-13-05,PT Tidak Ada,salah@example.com,XXX,0,abc,LAIN',
            'A-9,2024-01-05,PT ABC,andi@example.com,LIC-01,1,1000,PAID',
            // Satu transaksi dengan satu baris rusak ditolak seluruhnya.
            'A-3,2024-01-05,PT ABC,andi@example.com,LIC-01,1,1000,PAID',
            'A-3,2024-01-05,PT ABC,andi@example.com,XXX,1,1000,PAID',
        ])->assertOk();

        $response->assertJsonPath('data.valid_rows', 1)
            ->assertJsonPath('data.invalid_rows', 4)
            ->assertJsonPath('data.rows.0.subtotal', 2000)
            ->assertJsonPath('data.errors.0.line', 3)
            ->assertJsonCount(7, 'data.errors.0.messages');
        $this->assertDatabaseCount('sales_transactions', 1);
    }

    public function test_import_saves_valid_rows_as_pending_transactions(): void
    {
        $this->upload('', [
            'A-1;05/01/2024;PT ABC;ANDI@example.com;lic-01;2;1.500.000;PAID',
            'A-1;05/01/2024;PT ABC;andi@example.com;SVC-01;1;500000,50;PAID',
            'A-2;2024-02-01;PT ABC;andi@example.com;XXX;1;1000;PAID',
        ], header: str_replace(',', ';', "\xEF\xBB\xBF".self::HEADER))
            ->assertCreated()
            ->assertJsonPath('data.success_rows', 2)
            ->assertJsonPath('data.failed_rows', 1)
            ->assertJsonPath('data.status', 'PARTIAL');

        $transaction = SalesTransaction::with('items')->sole();
        $this->assertSame('A-1', $transaction->transaction_number);
        $this->assertSame('PENDING', $transaction->validation_status);
        $this->assertSame($this->sales->id, $transaction->user_id);
        $this->assertSame('2024-01-05', $transaction->transaction_date->toDateString());
        $this->assertEquals(3_500_000.5, (float) $transaction->total_amount);
        $this->assertCount(2, $transaction->items);
        $this->assertSame(SalesImport::sole()->id, $transaction->import_id);
        $this->assertDatabaseHas('user_activity_logs', ['action' => 'IMPORT', 'user_id' => $this->admin->id]);

        $this->getJson('/api/v1/sales-imports')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_import_without_valid_rows_and_row_limit(): void
    {
        $this->upload('', ['A-2,2024-02-01,PT ABC,andi@example.com,XXX,1,1000,PAID'])->assertStatus(422);
        $this->assertDatabaseCount('sales_imports', 0);

        $this->putJson('/api/v1/settings', [
            'company_name' => 'PT X', 'company_address' => null, 'session_hours' => 8, 'remember_days' => 10, 'import_max_rows' => 1,
        ])->assertOk();
        $this->upload('/preview', [
            'A-1,2024-01-05,PT ABC,andi@example.com,LIC-01,1,1000,PAID',
            'A-2,2024-01-05,PT ABC,andi@example.com,LIC-01,1,1000,PAID',
        ])->assertStatus(422);
    }
}
