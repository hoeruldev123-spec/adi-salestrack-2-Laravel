<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\SalesTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesActors;
use Tests\TestCase;

class AnalyticsYearRangeTest extends TestCase
{
    use CreatesActors, RefreshDatabase;

    private function seedYears(): void
    {
        $owner = ['user_id' => $this->actor(Role::SALES->value)->id, 'company_id' => Company::factory()->create()->id];

        foreach ([2022 => 100, 2023 => 200, 2024 => 300] as $year => $amount) {
            SalesTransaction::factory()->create($owner + [
                'opportunity_id' => null,
                'transaction_date' => "{$year}-06-15",
                'total_amount' => $amount * 1_000_000,
                'status' => 'PAID',
            ]);
            foreach (['WON' => 2, 'LOST' => 1] as $status => $n) {
                for ($i = 0; $i < $n; $i++) {
                    Opportunity::factory()->create($owner + [
                        'status' => $status,
                        'stage' => 'CLOSING',
                        'value' => 50_000_000,
                        'closing_date' => "{$year}-06-15",
                        'expected_close_date' => "{$year}-06-15",
                    ]);
                }
            }
        }
    }

    public function test_dashboard_and_pipeline_accept_a_year_range(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $this->seedYears();

        $dash = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/analytics/dashboard?year_from=2023&year_to=2024')
            ->assertOk()
            ->json('data');
        $this->assertEqualsWithDelta(500_000_000, $dash['total_revenue'], 1);
        $this->assertSame(4, $dash['won_opportunities']);
        $this->assertSame(['from_year' => 2023, 'to_year' => 2024], $dash['period']);

        $pipe = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/analytics/pipeline?year_from=2024&year_to=2022')
            ->assertOk()
            ->json('data');
        $this->assertSame(6, $pipe['won']);
        $this->assertSame(3, $pipe['lost']);
        $this->assertEqualsWithDelta(150_000_000, $pipe['lost_value'], 1);

        $single = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/analytics/revenue?year=2022')
            ->assertOk()
            ->json('data');
        $this->assertEqualsWithDelta(100_000_000, $single['total'], 1);
        $this->assertCount(12, $single['monthly']);

        $range = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/v1/analytics/revenue?year_from=2022&year_to=2023')
            ->assertOk()
            ->json('data');
        $this->assertEqualsWithDelta(300_000_000, $range['total'], 1);
        $this->assertCount(24, $range['monthly']);
    }

    public function test_open_deal_counts_in_every_period_it_is_active(): void
    {
        $manager = $this->actor(Role::SALES_MANAGER->value);
        $owner = ['user_id' => $this->actor(Role::SALES->value)->id, 'company_id' => Company::factory()->create()->id];

        // Dibuat Nov 2025, target closing Mar 2026: aktif pada 2025 dan 2026.
        Opportunity::factory()->create($owner + [
            'status' => 'OPEN',
            'stage' => 'PROPOSAL',
            'value' => 400_000_000,
            'closing_date' => '2026-03-20',
            'expected_close_date' => '2026-03-20',
            'created_at' => '2025-11-10 09:00:00',
        ]);

        foreach (['year_from=2021&year_to=2025' => 1, 'year=2026' => 1, 'year=2024' => 0, 'year=2027' => 0] as $query => $expected) {
            $pipe = $this->actingAs($manager, 'sanctum')
                ->getJson("/api/v1/analytics/pipeline?{$query}")
                ->assertOk()
                ->json('data');
            $this->assertSame($expected, $pipe['open'], $query);

            $dash = $this->actingAs($manager, 'sanctum')
                ->getJson("/api/v1/analytics/dashboard?{$query}")
                ->assertOk()
                ->json('data');
            $this->assertEqualsWithDelta($expected * 400_000_000, $dash['total_pipeline'], 1, $query);
        }
    }
}
