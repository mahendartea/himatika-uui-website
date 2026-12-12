<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Jangan percayai X-Forwarded-* secara default (bisa dipalsukan untuk
        // bypass rate limit). Hanya aktif bila TRUSTED_PROXIES diisi.
        $trustedProxies = config('app.trusted_proxies', []);

        if (! empty($trustedProxies)) {
            TrustProxies::at($trustedProxies);
        }

        Vite::prefetch(concurrency: 3);

        if (app()->isProduction()) {
            Vite::useCspNonce();
            URL::forceScheme('https');
        }
    }
}