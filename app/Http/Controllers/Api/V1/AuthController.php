<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\VerifyCaptchaRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\CaptchaPass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Verifikasi reCAPTCHA sebelum halaman login ditampilkan.
     * Menerbitkan tiket berumur pendek yang wajib dikirim ke /auth/login.
     */
    public function verifyCaptcha(VerifyCaptchaRequest $request)
    {
        $issued = CaptchaPass::issue($request->ip());

        return ApiResponse::success([
            'captcha_pass' => $issued['pass'],
            'expires_at' => $issued['expires_at'],
        ], 'Verifikasi berhasil');
    }

    public function login(LoginRequest $request)
    {
        $user = User::with('role')->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return ApiResponse::unauthorized('Invalid credentials');
        }

        if ($user->status !== 'ACTIVE') {
            return ApiResponse::forbidden('User account is inactive');
        }

        // "Ingat saya": token berlaku lebih lama (default 30 hari vs 12 jam).
        $remember = $request->boolean('remember');
        $expiresAt = $remember
            ? now()->addDays((int) config('auth.token_lifetime.remember_days', 30))
            : now()->addHours((int) config('auth.token_lifetime.default_hours', 12));

        $token = $user->createToken('api-token-'.$user->id, ['*'], $expiresAt);

        return ApiResponse::success([
            'user' => new UserResource($user),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'remember' => $remember,
        ], 'Login successful');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'Logout successful');
    }

    public function me(Request $request)
    {
        return ApiResponse::success(
            new UserResource($request->user()->load('role')),
            'User retrieved successfully'
        );
    }
}
