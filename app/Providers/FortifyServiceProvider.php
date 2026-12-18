<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));

        RateLimiter::for('yatu-login', function (Request $request) {
            $username = $request->input(Fortify::username());
            $email = is_string($username) ? Str::lower(trim($username)) : '';
            $attempts = config('yatu.login_rate_limit');

            return [
                Limit::perMinute($attempts)->by('account:'.hash('sha256', $email.'|'.$request->ip())),
                Limit::perMinute($attempts * 5)->by('ip:'.$request->ip()),
            ];
        });
    }
}
