<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Sales\SalesPerformanceService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    public function __construct(private readonly SalesPerformanceService $performanceService) {}

    public function show(Request $request)
    {
        $user = $request->user()->load('role');

        $data = (new UserResource($user))->toArray($request);

        if ($user->role?->name === Role::SALES->value) {
            $data['performance'] = $this->performanceService->forUser($user);
        }

        return ApiResponse::success($data, 'Profile retrieved successfully');
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();

        $data = $request->validated();
        unset($data['current_password']);

        $passwordChanged = ! empty($data['password']);
        if (! $passwordChanged) {
            unset($data['password']);
        }

        $user->update($data);

        // Setelah ganti password, sesi (token) di perangkat lain dicabut;
        // sesi yang sedang dipakai tetap aktif.
        if ($passwordChanged) {
            $current = $user->currentAccessToken();
            $user->tokens()
                ->when($current instanceof PersonalAccessToken, fn ($q) => $q->where('id', '!=', $current->getKey()))
                ->delete();
        }

        return ApiResponse::success(
            new UserResource($user->fresh('role')),
            'Profile updated successfully'
        );
    }
}
