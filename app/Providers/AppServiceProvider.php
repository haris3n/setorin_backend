<?php

namespace App\Providers;

use App\Http\Responses\FilamentLogoutResponse;
use App\Models\TransaksiPenyetoran;
use App\Observers\TransaksiPenyetoranObserver;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponse::class, FilamentLogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Register observer
        TransaksiPenyetoran::observe(TransaksiPenyetoranObserver::class);

        // Configure rate limiting
        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        // Rate limit untuk API - 60 request per menit
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Rate limit untuk login - 5 attempt per menit
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Rate limit untuk register (lebih longgar di lokal untuk pengujian, tetap terlindungi di production)
        RateLimiter::for('register', function (Request $request) {
            $perMinute = $this->app->environment('local', 'testing') ? 30 : 10;

            return Limit::perMinute($perMinute)
                ->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'status' => false,
                        'message' => 'Terlalu banyak percobaan registrasi. Silakan coba lagi dalam 1 menit.',
                    ], 429);
                });
        });

        // Rate limit untuk OTP - 10 request per menit (pembatasan percobaan & jeda 60 detik ditangani OtpService)
        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
