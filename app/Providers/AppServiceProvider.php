<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        if (app()->environment('production') || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8));

        Mail::extend('brevo', function () {
            $apiKey = (string) (
                config('services.brevo.key')
                ?: getenv('BREVO_API_KEY')
                ?: ($_SERVER['BREVO_API_KEY'] ?? $_ENV['BREVO_API_KEY'] ?? '')
            );

            return new BrevoApiTransport($apiKey);
        });
    }
}