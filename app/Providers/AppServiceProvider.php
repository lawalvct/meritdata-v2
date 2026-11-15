<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\CurrentTerm;
use Illuminate\Database\QueryException;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentTerm::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Parents and students mostly sign in on phones, so keep the rule short but not trivial.
        Password::defaults(fn (): Password => Password::min(6)->max(72));

        try {
            Setting::applyToConfig();
        } catch (QueryException) {
            // Fresh install before `migrate`: keep the defaults from config/school.php.
        }
    }
}
