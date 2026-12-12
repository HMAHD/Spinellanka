<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Providers\AppServiceProvider;
use Closure;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class PrepareInstallerSessionAndCache
{
    /**
     * Keep `/install` session and rate-limit cache on file storage until installation finishes,
     * so pre-migration requests and the transition across `migrate` never lose CSRF/unlock state.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->is('install', 'install/*')
            && ! File::exists((string) config('installer.lock_path', storage_path('app/private/installed.lock')))
        ) {
            if (config('session.driver') === 'database') {
                Config::set('session.driver', 'file');
                app('session')->forgetDrivers();
            }

            $switchedCache = false;

            if (config('cache.default') === 'database') {
                Config::set('cache.default', 'file');
                app('cache')->setDefaultDriver('file');
                $switchedCache = true;
            }

            if (config('cache.limiter') === 'database') {
                Config::set('cache.limiter', 'file');
                $switchedCache = true;
            }

            if ($switchedCache) {
                app()->forgetInstance(CacheRateLimiter::class);
                RateLimiter::swap(app(CacheRateLimiter::class));
                AppServiceProvider::registerRateLimiters();
            }
        }

        return $next($request);
    }
}
