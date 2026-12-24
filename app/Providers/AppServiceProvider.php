<?php

namespace App\Providers;

use App\Support\Visitor;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$request->ip()),
            Limit::perHour(30)->by('login-hour:'.$request->ip()),
        ]);

        RateLimiter::for('uploads', fn (Request $request) => [
            Limit::perMinute(10)->by('upload:'.(Visitor::from($request)->owner ?? $request->ip())),
            Limit::perHour(60)->by('upload-hour:'.$request->ip()),
        ]);
    }
}
