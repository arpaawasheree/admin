<?php

namespace App\Providers;

use App\Services\Music\JsonMusicLibrary;
use App\Services\Music\MusicLibrary;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Beta: metadata lagu di ./data/music. Ganti binding ini untuk Supabase.
        $this->app->singleton(MusicLibrary::class, function (): MusicLibrary {
            return new JsonMusicLibrary((string) config('music.storage_path'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('dashboard', function (Request $request) {
            $identifier = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(max(1, (int) config('security.dashboard_requests_per_minute', 120)))
                ->by('dashboard:'.$identifier);
        });
    }
}
