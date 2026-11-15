<?php

namespace App\Providers;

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
        // Parents and students mostly sign in on phones, so keep the rule short but not trivial.
        Password::defaults(fn (): Password => Password::min(6)->max(72));
    }
}
