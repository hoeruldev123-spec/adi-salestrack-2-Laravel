<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ForecastRun;
use App\Services\Forecast\ForecastEvaluationService;
use App\Services\Forecast\ForecastResultService;
use App\Services\SystemSettingService;
use App\Support\ApiResponse;
use App\Support\Csv;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laporan hasil prediksi beserta perbandingannya dengan realisasi. Hanya untuk
 * Manager Sales.
 */
class ForecastReportController extends Controller
{
    public function __construct(
        private readonly ForecastResultService $resultService,
        private readonly ForecastEvaluationService $evaluationService,
        private readonly SystemSettingService $settings,
    ) {}

    public function show(ForecastRun $forecastRun)
    {
        $this->authorize('view', $forecastRun);

        return ApiResponse::success($this->report($forecastRun), 'Forecast report retrieved successfully');
    }

    public function export(ForecastRun $forecastRun)
    {
        $this->authorize('view', $forecastRun);

        $rows = array_map(
            fn (array $period) => [$period['period'], $period['forecast'], $period['actual'], $period['error_percentage']],
            $this->report($forecastRun)['periods']
        );

        return new Response(Csv::build(['periode', 'prediksi', 'realisasi', 'galat_persen'], $rows), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-prediksi-'.$forecastRun->id.'.csv"',
        ]);
    }

    private function report(ForecastRun $run): array
    {
        $result = $this->resultService->summary($run);

        if ($result === null) {
            return ['company' => $this->settings->letterhead(), 'forecast' => null, 'periods' => [], 'mape' => null];
        }

        $evaluation = $this->evaluationService->monthlyEvaluation($run);

        return [
            'company' => $this->settings->letterhead(),
            'forecast' => array_diff_key($result, ['opportunities' => true]),
            'periods' => $evaluation['periods'],
            'mape' => $evaluation['mape'],
        ];
    }
}
