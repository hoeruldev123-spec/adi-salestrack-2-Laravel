<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SalesImportRequest;
use App\Models\SalesImport;
use App\Services\Sales\SalesImportService;
use App\Support\ApiResponse;

class SalesImportController extends Controller
{
    public function __construct(private readonly SalesImportService $importService) {}

    /** Riwayat impor terakhir. */
    public function index()
    {
        return ApiResponse::success(
            SalesImport::query()->with('user:id,name')->latest('id')->limit(10)->get(),
            'Import history retrieved successfully'
        );
    }

    public function preview(SalesImportRequest $request)
    {
        return ApiResponse::success(
            $this->importService->preview($request->file('file')),
            'File berhasil diperiksa'
        );
    }

    public function store(SalesImportRequest $request)
    {
        $import = $this->importService->import($request->file('file'), $request->user());

        return ApiResponse::created(
            $import,
            "{$import->success_rows} baris berhasil diimpor, {$import->failed_rows} baris gagal"
        );
    }
}
