<?php

namespace App\Services\Forecast;

use App\Exceptions\BusinessRuleException;
use App\Models\ForecastRun;
use App\Models\ForecastScenario;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Pagination\LengthAwarePaginator;

class ForecastRunService
{
    private const MODULE = 'Forecast';

    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return ForecastRun::query()
            ->with(['user', 'createdBy', 'result', 'principal', 'publisher'])
            ->when($filters['forecast_type'] ?? null, fn ($query, $type) => $query->where('forecast_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['principal_id'] ?? null, fn ($query, $principalId) => $query->where('principal_id', $principalId))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('forecast_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, User $user): ForecastRun
    {
        $data['created_by'] = $user->id;
        $data['user_id'] = $user->id;
        $data['forecast_name'] = $data['forecast_name'] ?? ($data['name'] ?? null);
        $data['name'] = $data['name'] ?? $data['forecast_name'];
        $data['forecast_type'] = $data['forecast_type'] ?? 'OPPORTUNITY';
        $data['forecast_scope'] = $data['forecast_scope'] ?? 'OPPORTUNITY';
        $data['revenue_category'] = strtoupper($data['revenue_category'] ?? 'ALL');
        $data['status'] = 'PENDING';

        $data['forecast_start_date'] = $data['forecast_start_date']
            ?? $data['period_start']
            ?? $data['start_period']
            ?? null;
        $data['forecast_end_date'] = $data['forecast_end_date']
            ?? $data['period_end']
            ?? $data['end_period']
            ?? null;

        $data['period_start'] = $data['period_start']
            ?? $data['start_period']
            ?? $data['forecast_start_date'];
        $data['period_end'] = $data['period_end']
            ?? $data['end_period']
            ?? $data['forecast_end_date'];
        $data['start_period'] = $data['start_period'] ?? $data['forecast_start_date'];
        $data['end_period'] = $data['end_period'] ?? $data['forecast_end_date'];

        $data['recommendation_thresholds'] = array_merge(
            config('salestrack.forecast.recommendations', []),
            $data['recommendation_thresholds'] ?? []
        );

        $run = ForecastRun::create($data);
        $this->activityLog->record('RUN', self::MODULE, "Menjalankan simulasi {$run->name}", $run, $user);

        return $run;
    }

    public function destroy(ForecastRun $run): void
    {
        if ($run->isPublished()) {
            throw new BusinessRuleException('Hasil prediksi masih dipublikasikan. Batalkan publikasinya sebelum menghapus.');
        }

        $run->delete();
        $this->activityLog->record('DELETE', self::MODULE, "Menghapus forecast {$run->name}", $run);
    }

    /** Menyetujui hasil simulasi agar dapat dilihat Sales. */
    public function publish(ForecastRun $run, User $user): ForecastRun
    {
        if ($run->status !== 'COMPLETED') {
            throw new BusinessRuleException('Hasil prediksi belum dapat dipublikasikan karena simulasi belum selesai.');
        }

        if (! $run->isPublished()) {
            $run->update(['published_at' => now(), 'published_by' => $user->id]);
            $this->activityLog->record('PUBLISH', self::MODULE, "Mempublikasikan hasil prediksi {$run->name}", $run, $user);
        }

        return $run;
    }

    public function unpublish(ForecastRun $run, User $user): ForecastRun
    {
        if ($run->isPublished()) {
            $run->update(['published_at' => null, 'published_by' => null]);
            $this->activityLog->record('UNPUBLISH', self::MODULE, "Membatalkan publikasi hasil prediksi {$run->name}", $run, $user);
        }

        return $run;
    }

    public function scenarios(ForecastRun $run, array $filters): LengthAwarePaginator
    {
        return $run->scenarios()
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function createScenario(ForecastRun $run, array $data): ForecastScenario
    {
        $data['forecast_run_id'] = $run->id;

        return ForecastScenario::create($data);
    }

    public function destroyScenario(ForecastRun $run, ForecastScenario $scenario): void
    {
        if ($scenario->forecast_run_id !== $run->id) {
            abort(404);
        }

        $scenario->delete();
    }
}
