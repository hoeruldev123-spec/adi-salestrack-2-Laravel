<?php

namespace App\Services\Analytics;

use App\Enums\OpportunityStatus;
use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use App\Models\ForecastRun;
use App\Models\Opportunity;
use App\Models\SalesTransaction;
use App\Models\User;
use App\Services\Sales\SalesTargetService;
use App\Support\SqlDialect;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function __construct(private readonly SalesTargetService $salesTargetService) {}

    public function dashboard(array|string|null $filters = null, ?User $authUser = null): array
    {
        $period = $this->period($filters);
        $isAll = $period === null;
        $year = $isAll ? 'ALL' : ($period[0] === $period[1] ? (string) $period[0] : "{$period[0]}-{$period[1]}");
        $from = $isAll ? null : "{$period[0]}-01-01";
        $to = $isAll ? null : "{$period[1]}-12-31";

        $isSales = $authUser && ($authUser->role?->name === 'SALES');

        $paidTransactions = SalesTransaction::query()
            ->counted()
            ->when(! $isAll, fn ($q) => $q->whereBetween('transaction_date', [$from, $to]))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));

        $totalRevenue = (float) (clone $paidTransactions)->sum('total_amount');

        $openOpportunities = Opportunity::where('status', OpportunityStatus::OPEN->value)
            ->tap(fn ($q) => $this->openIn($q, $period))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $totalPipeline = (float) (clone $openOpportunities)->sum('value');

        $wonOpportunities = Opportunity::where('status', OpportunityStatus::WON->value)
            ->tap(fn ($q) => $this->closedIn($q, $period))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $wonRevenue = (float) (clone $wonOpportunities)->sum('value');

        $totalClosed = Opportunity::whereIn('status', [
            OpportunityStatus::WON->value,
            OpportunityStatus::LOST->value,
        ])
            ->tap(fn ($q) => $this->closedIn($q, $period))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id))
            ->count();
        $wonCount = (clone $wonOpportunities)->count();
        $winRate = $totalClosed > 0 ? round(($wonCount / $totalClosed) * 100, 2) : 0;

        $wonTransactions = (clone $paidTransactions)->count();
        $averageDealSize = $wonTransactions > 0
            ? round($totalRevenue / $wonTransactions, 2)
            : 0;

        $latestForecast = $this->latestForecastFor($authUser);
        $forecastRevenue = $latestForecast?->result?->mean ? (float) $latestForecast->result->mean : null;
        $targetProbability = $latestForecast?->result?->target_probability ? (float) $latestForecast->result->target_probability : null;

        return [
            'year' => $year,
            'period' => $isAll ? null : ['from_year' => $period[0], 'to_year' => $period[1]],
            'total_revenue' => $totalRevenue,
            'total_pipeline' => $totalPipeline,
            'won_revenue' => $wonRevenue,
            'win_rate' => $winRate,
            'average_deal_size' => $averageDealSize,
            'open_opportunities' => (clone $openOpportunities)->count(),
            'won_opportunities' => $wonCount,
            'transaction_count' => $wonTransactions,
            'forecast_revenue' => $forecastRevenue,
            'target_probability' => $targetProbability,
            'sales_target' => $this->salesTargetService->achievement($period, $isSales ? $authUser->id : null),
        ];
    }

    /**
     * Prediksi untuk kartu dashboard: Manager Sales melihat hasil terbaru, Sales
     * hanya yang sudah dipublikasikan, Admin tidak melihat prediksi.
     */
    private function latestForecastFor(?User $user): ?ForecastRun
    {
        if ($user?->hasRole('ADMIN')) {
            return null;
        }

        return ForecastRun::where('status', 'COMPLETED')
            ->whereHas('result', fn ($q) => $q->where('mean', '>', 0))
            ->when($user?->hasRole('SALES'), fn ($q) => $q->published()->reorder()->latest('published_at'))
            ->latest('id')
            ->first();
    }

    public function revenue(array $filters = [], ?User $authUser = null): array
    {
        $period = $this->period($filters);
        $from = $filters['from'] ?? ($period ? "{$period[0]}-01-01" : null);
        $to = $filters['to'] ?? ($period ? "{$period[1]}-12-31" : null);
        $isAll = ! ($from && $to);
        if ($period === null && ! $isAll) {
            $period = [(int) substr($from, 0, 4), (int) substr($to, 0, 4)];
        }

        $isSales = $authUser && ($authUser->role?->name === 'SALES');

        $base = SalesTransaction::query()
            ->counted()
            ->when(! $isAll && $from && $to, fn ($q) => $q->whereBetween('transaction_date', [$from, $to]))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));

        $periods = [];
        if ($isAll) {
            $monthly = (clone $base)
                ->selectRaw(SqlDialect::yearMonth('transaction_date').' as period, SUM(total_amount) as total')
                ->groupBy('period')
                ->orderBy('period')
                ->pluck('total', 'period')
                ->map(fn ($v) => (float) $v);

            $earliest = (clone $base)->min('transaction_date') ?: '2020-01-01';
            $latest = (clone $base)->max('transaction_date') ?: '2025-12-31';
            $cursor = Carbon::parse($earliest)->startOfMonth();
            $end = Carbon::parse($latest)->startOfMonth();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m');
                $periods[$key] = $monthly[$key] ?? 0.0;
                $cursor->addMonth();
            }
            $from = Carbon::parse($earliest)->toDateString();
            $to = Carbon::parse($latest)->toDateString();
        } else {
            $monthly = (clone $base)
                ->selectRaw(SqlDialect::yearMonth('transaction_date').' as period, SUM(total_amount) as total')
                ->groupBy('period')
                ->orderBy('period')
                ->pluck('total', 'period')
                ->map(fn ($v) => (float) $v);

            $cursor = Carbon::parse($from)->startOfMonth();
            $end = Carbon::parse($to)->startOfMonth();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m');
                $periods[$key] = $monthly[$key] ?? 0.0;
                $cursor->addMonth();
            }
        }

        return [
            'from' => $from,
            'to' => $to,
            'total' => (float) (clone $base)->sum('total_amount'),
            'monthly' => $periods,
            'by_principal' => $this->revenueByPrincipal($isAll ? null : $from, $isAll ? null : $to, $isSales ? $authUser->id : null),
            'by_customer' => $this->revenueByCustomer($base),
            'by_product' => $this->revenueByProduct($isAll ? null : $from, $isAll ? null : $to, $isSales ? $authUser->id : null),
            'by_salesperson' => $this->revenueBySalesperson($base),
        ];
    }

    public function pipeline(?User $authUser = null, array|string|null $filters = null): array
    {
        $isSales = $authUser && ($authUser->role?->name === 'SALES');
        $period = $this->period($filters);
        $isAll = $period === null;

        $open = Opportunity::where('status', OpportunityStatus::OPEN->value)
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $won = Opportunity::where('status', OpportunityStatus::WON->value)
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $lost = Opportunity::where('status', OpportunityStatus::LOST->value)
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $cancelled = Opportunity::where('status', OpportunityStatus::CANCELLED->value)
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));
        $onHold = Opportunity::where('status', OpportunityStatus::ON_HOLD->value)
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));

        if (! $isAll) {
            $yearFilter = fn ($q) => $this->closedIn($q, $period, true);
            $this->openIn($open, $period);
            $won->where($yearFilter);
            $lost->where($yearFilter);
            $cancelled->where($yearFilter);
            $onHold->where($yearFilter);
        }

        $totalClosed = $won->count() + $lost->count();

        return [
            'total_pipeline' => (float) $open->sum('value'),
            'open' => $open->count(),
            'open_value' => (float) (clone $open)->sum('value'),
            'won' => $won->count(),
            'won_value' => (float) (clone $won)->sum('value'),
            'lost' => $lost->count(),
            'lost_value' => (float) (clone $lost)->sum('value'),
            'cancelled' => $cancelled->count(),
            'on_hold' => $onHold->count(),
            'win_rate' => $totalClosed > 0 ? round(($won->count() / $totalClosed) * 100, 2) : 0,
        ];
    }

    public function performance(array $filters = [], ?User $authUser = null): array
    {
        $period = $this->period($filters);
        $from = $filters['from'] ?? ($period ? "{$period[0]}-01-01" : null);
        $to = $filters['to'] ?? ($period ? "{$period[1]}-12-31" : null);
        $isAll = ! ($from && $to);
        if ($period === null && ! $isAll) {
            $period = [(int) substr($from, 0, 4), (int) substr($to, 0, 4)];
        }

        $isSales = $authUser && ($authUser->role?->name === 'SALES');

        $transactions = SalesTransaction::query()
            ->counted()
            ->when(! $isAll && $from && $to, fn ($q) => $q->whereBetween('transaction_date', [$from, $to]))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id));

        $oppsByUser = Opportunity::query()
            ->tap(fn ($q) => $this->closedIn($q, $period))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id))
            ->select(
                'user_id',
                DB::raw('COUNT(*) as total_opps'),
                DB::raw("SUM(CASE WHEN status = 'WON' THEN 1 ELSE 0 END) as won_opps")
            )
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $bySalesperson = (clone $transactions)
            ->select('user_id', DB::raw('COUNT(*) as deals'), DB::raw('SUM(total_amount) as revenue'))
            ->with(['user:id,name,role_id,gender,avatar,avatar_upload', 'user.role:id,name'])
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->get()
            ->map(function ($row) use ($oppsByUser) {
                $oppStats = $oppsByUser->get($row->user_id);
                $oppCount = $oppStats ? (int) $oppStats->total_opps : (int) $row->deals;
                $wonCount = $oppStats ? (int) $oppStats->won_opps : (int) $row->deals;
                $winRate = $oppCount > 0 ? round(($wonCount / $oppCount) * 100, 2) : 100.0;

                return [
                    'user' => $row->user?->avatarSummary(),
                    'deals' => $row->deals,
                    'opportunities_count' => $oppCount,
                    'win_count' => $wonCount,
                    'win_rate' => $winRate,
                    'revenue' => (float) $row->revenue,
                    'average_deal_size' => $row->deals > 0 ? round($row->revenue / $row->deals, 2) : 0,
                ];
            })->values();

        $byProduct = DB::table('sales_transaction_items')
            ->join('sales_transactions', 'sales_transactions.id', '=', 'sales_transaction_items.sales_transaction_id')
            ->join('products', 'products.id', '=', 'sales_transaction_items.product_id')
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->where('sales_transactions.validation_status', ValidationStatus::VALIDATED->value)
            ->when(! $isAll && $from && $to, fn ($q) => $q->whereBetween('sales_transactions.transaction_date', [$from, $to]))
            ->when($isSales, fn ($q) => $q->where('sales_transactions.user_id', $authUser->id))
            ->select('products.id', 'products.name', DB::raw('SUM(sales_transaction_items.subtotal) as revenue'), DB::raw('SUM(sales_transaction_items.quantity) as quantity'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'quantity' => $row->quantity,
                'revenue' => (float) $row->revenue,
            ]);

        $closedOpportunities = Opportunity::whereIn('status', [
            OpportunityStatus::WON->value,
            OpportunityStatus::LOST->value,
        ])
            ->tap(fn ($q) => $this->closedIn($q, $period))
            ->when($isSales, fn ($q) => $q->where('user_id', $authUser->id))
            ->get(['created_at', 'updated_at']);

        $totalDays = 0;
        $closedCount = 0;
        foreach ($closedOpportunities as $opportunity) {
            $cycle = $opportunity->created_at->diffInDays($opportunity->updated_at);
            $totalDays += $cycle;
            $closedCount++;
        }

        return [
            'by_salesperson' => $bySalesperson,
            'by_product' => $byProduct,
            'average_deal_size' => $this->averageDealSize($isAll ? null : $from, $isAll ? null : $to, $isSales ? $authUser->id : null),
            'average_sales_cycle_days' => $closedCount > 0 ? round($totalDays / $closedCount, 1) : 0,
        ];
    }

    /**
     * Periode filter dalam tahun: `year` (satu tahun, atau ALL) atau rentang
     * `year_from` s.d. `year_to`. Null berarti semua periode.
     *
     * @return array{0: int, 1: int}|null
     */
    private function period(array|string|null $filters): ?array
    {
        if (! is_array($filters)) {
            $filters = ['year' => $filters];
        }

        $fromYear = $filters['year_from'] ?? null;
        $toYear = $filters['year_to'] ?? null;
        $fromYear = $fromYear !== null && strtoupper((string) $fromYear) !== 'ALL' && $fromYear !== '' ? (int) $fromYear : null;
        $toYear = $toYear !== null && strtoupper((string) $toYear) !== 'ALL' && $toYear !== '' ? (int) $toYear : null;

        if ($fromYear || $toYear) {
            $start = $fromYear ?: $toYear;
            $end = $toYear ?: $fromYear;

            return $start <= $end ? [$start, $end] : [$end, $start];
        }

        $year = $filters['year'] ?? null;
        if (! $year || strtoupper((string) $year) === 'ALL') {
            return null;
        }

        return [(int) $year, (int) $year];
    }

    /**
     * Batasi opportunity ke periode berdasarkan tanggal closing (atau perkiraan
     * closing bila belum ada; opsional tanggal dibuat bila keduanya kosong).
     */
    /**
     * Deal open dihitung pada periode bila masih aktif di dalamnya: dibuat sebelum akhir
     * periode dan target closing-nya belum lewat sebelum awal periode. Jadi deal yang dibuat
     * akhir 2025 dengan target closing 2026 tetap tampil saat filter 2025 atau 2026.
     */
    private function openIn($query, ?array $period)
    {
        if ($period === null) {
            return $query;
        }

        $start = "{$period[0]}-01-01";
        $end = "{$period[1]}-12-31 23:59:59";

        return $query->where('created_at', '<=', $end)
            ->where(function ($sub) use ($start) {
                $sub->where('closing_date', '>=', $start)
                    ->orWhere(fn ($q) => $q->whereNull('closing_date')->where('expected_close_date', '>=', $start))
                    ->orWhere(fn ($q) => $q->whereNull('closing_date')->whereNull('expected_close_date'));
            });
    }

    private function closedIn($query, ?array $period, bool $withCreated = false)
    {
        if ($period === null) {
            return $query;
        }

        $start = "{$period[0]}-01-01";
        $end = "{$period[1]}-12-31 23:59:59";

        return $query->where(function ($sub) use ($start, $end, $withCreated) {
            $sub->whereBetween('closing_date', [$start, $end])
                ->orWhere(fn ($q) => $q->whereNull('closing_date')->whereBetween('expected_close_date', [$start, $end]));

            if ($withCreated) {
                $sub->orWhere(fn ($q) => $q->whereNull('closing_date')->whereNull('expected_close_date')->whereBetween('created_at', [$start, $end]));
            }
        });
    }

    private function revenueByPrincipal(?string $from = null, ?string $to = null, ?int $salesUserId = null)
    {
        return DB::table('sales_transaction_items')
            ->join('sales_transactions', 'sales_transactions.id', '=', 'sales_transaction_items.sales_transaction_id')
            ->join('products', 'products.id', '=', 'sales_transaction_items.product_id')
            ->join('principals', 'principals.id', '=', 'products.principal_id')
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->where('sales_transactions.validation_status', ValidationStatus::VALIDATED->value)
            ->when($from && $to, fn ($q) => $q->whereBetween('sales_transactions.transaction_date', [$from, $to]))
            ->when($salesUserId, fn ($q) => $q->where('sales_transactions.user_id', $salesUserId))
            ->select('principals.id', 'principals.name', DB::raw('SUM(sales_transaction_items.subtotal) as revenue'))
            ->groupBy('principals.id', 'principals.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'revenue' => (float) $row->revenue,
            ]);
    }

    private function revenueByCustomer($base)
    {
        return (clone $base)
            ->select('company_id', DB::raw('SUM(total_amount) as revenue'))
            ->with('company:id,name')
            ->groupBy('company_id')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'company' => $row->company ? ['id' => $row->company->id, 'name' => $row->company->name] : null,
                'revenue' => (float) $row->revenue,
            ])
            ->values();
    }

    private function revenueByProduct(?string $from = null, ?string $to = null, ?int $salesUserId = null)
    {
        return DB::table('sales_transaction_items')
            ->join('sales_transactions', 'sales_transactions.id', '=', 'sales_transaction_items.sales_transaction_id')
            ->join('products', 'products.id', '=', 'sales_transaction_items.product_id')
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->where('sales_transactions.validation_status', ValidationStatus::VALIDATED->value)
            ->when($from && $to, fn ($q) => $q->whereBetween('sales_transactions.transaction_date', [$from, $to]))
            ->when($salesUserId, fn ($q) => $q->where('sales_transactions.user_id', $salesUserId))
            ->select('products.id', 'products.name', DB::raw('SUM(sales_transaction_items.subtotal) as revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'revenue' => (float) $row->revenue,
            ]);
    }

    private function revenueBySalesperson($base)
    {
        return (clone $base)
            ->select('user_id', DB::raw('SUM(total_amount) as revenue'))
            ->with(['user:id,name,role_id,gender,avatar,avatar_upload', 'user.role:id,name'])
            ->groupBy('user_id')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => [
                'user' => $row->user?->avatarSummary(),
                'revenue' => (float) $row->revenue,
            ])
            ->values();
    }

    private function averageDealSize(?string $from = null, ?string $to = null, ?int $salesUserId = null): float
    {
        $paid = SalesTransaction::query()->counted()
            ->when($from && $to, fn ($q) => $q->whereBetween('transaction_date', [$from, $to]))
            ->when($salesUserId, fn ($q) => $q->where('user_id', $salesUserId));

        $count = (clone $paid)->count();

        return $count > 0 ? round((clone $paid)->sum('total_amount') / $count, 2) : 0;
    }
}
