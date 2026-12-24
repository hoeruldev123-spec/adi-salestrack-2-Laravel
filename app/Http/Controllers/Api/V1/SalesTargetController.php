<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesTargetRequest;
use App\Models\SalesTarget;
use App\Services\Sales\SalesTargetService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class SalesTargetController extends Controller
{
    public function __construct(private readonly SalesTargetService $targetService) {}

    public function index(Request $request)
    {
        $request->validate(['year' => ['sometimes', 'integer', 'between:2000,2100']]);

        return ApiResponse::success(
            $this->targetService->listWithRealization($request->integer('year', (int) now()->year)),
            'Sales targets retrieved successfully'
        );
    }

    public function store(SalesTargetRequest $request)
    {
        return ApiResponse::created(
            $this->targetService->create($request->validated(), $request->user()),
            'Target penjualan berhasil disimpan'
        );
    }

    public function update(SalesTargetRequest $request, SalesTarget $salesTarget)
    {
        return ApiResponse::success(
            $this->targetService->update($salesTarget, $request->validated()),
            'Target penjualan berhasil diperbarui'
        );
    }
}
