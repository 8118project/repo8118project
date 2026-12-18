<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Only bootstrap runtime SQLite file when SQLite is the active driver
        if (config('database.default') === 'sqlite') {
            $liveDb = storage_path('app/live_818project.sqlite');
            $seedDb = database_path('database.sqlite');
            if (!file_exists($liveDb) && file_exists($seedDb)) {
                @mkdir(dirname($liveDb), 0755, true);
                @copy($seedDb, $liveDb);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
