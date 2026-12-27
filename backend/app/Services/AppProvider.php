<?php
namespace App\Services;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Sms::class, LogSms::class);
    }

    public function boot(): void
    {
        RateLimiter::for('auth', fn ($r) => [
            Limit::perMinute(30)->by($r->ip()),
            Limit::perMinute(6)->by('phone:'.Phone::normalize((string) $r->input('phone'))),
        ]);
    }
}
