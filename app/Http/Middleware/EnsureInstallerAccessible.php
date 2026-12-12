<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Installation\Services\InstallationStateService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstallerAccessible
{
    public function __construct(
        protected InstallationStateService $stateService,
    ) {}

    public function handle(Request $request, Closure $next, string $requireUnlocked = 'optional'): Response
    {
        if ($this->stateService->isInstalled() || ! config('installer.enabled', false)) {
            abort(404);
        }

        if (! app()->environment(['local', 'testing']) && ! $request->isSecure()) {
            abort(403, 'HTTPS is required for installation outside local environments.');
        }

        $configuredToken = trim((string) config('installer.token', ''));
        if (strlen($configuredToken) < 32) {
            abort(503, 'APP_INSTALL_TOKEN must be configured with at least 32 characters in deployment environment configuration.');
        }

        if ($requireUnlocked === 'unlocked' && ! (bool) $request->session()->get('installer.unlocked', false)) {
            if ($request->isMethod('GET')) {
                return $this->hardenHeaders(redirect()->route('install.index'));
            }

            abort(403, 'Unlock installation with your deployment APP_INSTALL_TOKEN first.');
        }

        /** @var Response $response */
        $response = $next($request);

        return $this->hardenHeaders($response);
    }

    protected function hardenHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');

        return $response;
    }
}
