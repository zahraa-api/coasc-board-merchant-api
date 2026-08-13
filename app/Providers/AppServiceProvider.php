<?php

namespace App\Providers;

use App\Contracts\Otp\OtpSender;
use App\Helpers\ApiResponse;
use App\Models\Company;
use App\Models\Merchant;
use App\Observers\CompanyObserver;
use App\Observers\MerchantObserver;
use App\Policies\CompanyPolicy;
use App\Policies\MerchantPolicy;
use App\Services\Otp\OtpiqService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OtpSender::class, OtpiqService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('otp-request', function (Request $request) {
            if (! config('api.rate_limits.otp_request.enabled')) {
                return Limit::none();
            }

            return [
                $this->perMinuteLimit('otp-request:ip:'.$request->ip(), 'otp_request'),
                $this->perMinuteLimit('otp-request:phone:'.$this->phoneIdentifier($request), 'otp_request'),
            ];
        });

        RateLimiter::for('otp-verification', function (Request $request) {
            if (! config('api.rate_limits.otp_verification.enabled')) {
                return Limit::none();
            }

            return [
                $this->perMinuteLimit('otp-verification:ip:'.$request->ip(), 'otp_verification'),
                $this->perMinuteLimit('otp-verification:phone:'.$this->phoneIdentifier($request), 'otp_verification'),
            ];
        });

        RateLimiter::for('api', function (Request $request) {
            if (! config('api.rate_limits.api.enabled')) {
                return Limit::none();
            }

            $identifier = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return $this->perMinuteLimit('api:'.$identifier, 'api');
        });

        RateLimiter::for('login', function (Request $request) {
            if (! config('api.rate_limits.login.enabled')) {
                return Limit::none();
            }

            return $this->perMinuteLimit('login:'.$request->ip(), 'login');
        });

        Merchant::observe(MerchantObserver::class);
        Gate::policy(Merchant::class, MerchantPolicy::class);

        Company::observe(CompanyObserver::class);
        Gate::policy(Company::class, CompanyPolicy::class);
    }

    private function perMinuteLimit(string $key, string $configuration): Limit
    {
        return Limit::perMinute((int) config("api.rate_limits.{$configuration}.per_minute"))
            ->by($key)
            ->response(fn (Request $request, array $headers) => ApiResponse::sendResponse(
                429,
                'Too many requests. Please try again later.',
            )->withHeaders($headers));
    }

    private function phoneIdentifier(Request $request): string
    {
        $phoneNumber = (string) $request->input('phone_prefix').(string) $request->input('phone');

        return hash('sha256', $phoneNumber);
    }
}
