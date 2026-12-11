<?php

namespace App\Providers;

use App\Support\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batasi percobaan login: 5x/menit per kombinasi email+IP, 20x/menit per IP.
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));
            $tooMany = fn (Request $request, array $headers) => ApiResponse::error(
                'Terlalu banyak percobaan login. Coba lagi dalam '.($headers['Retry-After'] ?? 60).' detik.',
                null,
                429,
            )->withHeaders($headers);

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip())->response($tooMany),
                Limit::perMinute(20)->by('login-ip:'.$request->ip())->response($tooMany),
            ];
        });

        // Verifikasi reCAPTCHA (halaman sebelum login): 10x/menit per IP.
        RateLimiter::for('captcha', fn (Request $request) => Limit::perMinute(10)
            ->by('captcha:'.$request->ip())
            ->response(fn (Request $request, array $headers) => ApiResponse::error(
                'Terlalu banyak percobaan verifikasi. Coba lagi dalam '.($headers['Retry-After'] ?? 60).' detik.',
                null,
                429,
            )->withHeaders($headers)));
    }
}
