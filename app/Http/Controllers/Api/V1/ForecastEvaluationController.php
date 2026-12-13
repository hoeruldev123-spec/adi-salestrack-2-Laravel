<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ForecastType;
use App\Http\Controllers\Controller;
use App\Models\ForecastRun;
use App\Models\ForecastScenario;
use App\Services\Forecast\ForecastEvaluationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ForecastEvaluationController extends Controller
{
    public function __construct(private readonly ForecastEvaluationService $evaluationService) {}

    public function evaluate(ForecastRun $forecastRun)
    {
        $this->authorize('view', $forecastRun);

        try {
            $result = $this->evaluationService->evaluateRun($forecastRun);
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), null, 422);
        }

        return ApiResponse::success($result, 'Forecast evaluation retrieved successfully');
    }

    public function backtest(Request $request, ForecastRun $forecastRun)
    {
        $this->authorize('view', $forecastRun);

        $request->validate([
            'periods' => ['sometimes', 'integer', 'between:1,24'],
            'seed' => ['sometimes', 'integer'],
            'method' => ['sometimes', 'in:historical,pipeline,annual'],
        ]);

        // Default: forecast berbasis opportunity diuji dengan backtest pipeline,
        // forecast HISTORICAL/COMBINED diuji dengan backtest deret waktu historis.
        $method = $request->query('method')
            ?? (in_array($forecastRun->forecast_type, [ForecastType::OPPORTUNITY->value, ForecastType::SCENARIO->value], true)
                ? 'pipeline'
                : 'historical');

        $periods = (int) $request->query('periods', 6);
        $seed = $request->has('seed') ? (int) $request->query('seed') : null;

        try {
            $result = match ($method) {
                'pipeline' => $this->evaluationService->pipelineBacktest($forecastRun, $periods, $seed),
                'annual' => $this->evaluationService->annualBacktest($forecastRun, $seed),
                default => $this->evaluationService->historicalBacktest($forecastRun, $periods, $seed),
            };
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), null, 422);
        }

        return ApiResponse::success($result, 'Historical backtest completed successfully');
    }

    public function compareScenario(ForecastRun $forecastRun, ForecastScenario $scenario)
    {
        $this->authorize('view', $forecastRun);

        if ($scenario->forecast_run_id !== $forecastRun->id) {
            return ApiResponse::notFound('Forecast scenario not found');
        }

        return ApiResponse::success(
            $this->evaluationService->compareScenarioToBaseline($forecastRun, $scenario),
            'Scenario comparison completed successfully'
        );
    }
}
