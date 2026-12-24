<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserActivityLogResource;
use App\Services\ActivityLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'user_id' => ['sometimes', 'nullable', 'integer'],
            'module' => ['sometimes', 'nullable', 'string', 'max:50'],
            'from' => ['sometimes', 'nullable', 'date'],
            'to' => ['sometimes', 'nullable', 'date'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        return ApiResponse::paginated(
            UserActivityLogResource::collection($this->activityLog->paginate($filters)),
            'Activity logs retrieved successfully'
        );
    }

    public function modules()
    {
        return ApiResponse::success($this->activityLog->modules(), 'Activity modules retrieved successfully');
    }
}
