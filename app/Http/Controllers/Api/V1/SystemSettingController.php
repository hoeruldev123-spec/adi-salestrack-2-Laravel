<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SystemSettingRequest;
use App\Services\SystemSettingService;
use App\Support\ApiResponse;

class SystemSettingController extends Controller
{
    public function __construct(private readonly SystemSettingService $settingService) {}

    public function index()
    {
        return ApiResponse::success($this->settingService->all(), 'System settings retrieved successfully');
    }

    public function update(SystemSettingRequest $request)
    {
        return ApiResponse::success(
            $this->settingService->update($request->validated(), $request->user()),
            'Konfigurasi berhasil disimpan'
        );
    }
}
