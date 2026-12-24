<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Forecast\PublishedForecastResource;
use App\Services\Forecast\ForecastResultService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class PublishedForecastController extends Controller
{
    public function __construct(private readonly ForecastResultService $resultService) {}

    public function index(Request $request)
    {
        return ApiResponse::paginated(
            PublishedForecastResource::collection(
                $this->resultService->listFor($request->user(), min($request->integer('per_page', 15), 100))
            ),
            'Forecast results retrieved successfully'
        );
    }

    public function show(Request $request, int $id)
    {
        $run = $this->resultService->findFor($request->user(), $id);

        if (! $run) {
            return ApiResponse::notFound('Hasil prediksi tidak ditemukan atau belum dipublikasikan');
        }

        return ApiResponse::success([
            'forecast' => new PublishedForecastResource($run),
            'histogram' => $this->resultService->distribution($run)['histogram'],
        ], 'Forecast result retrieved successfully');
    }
}
