<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Filament\Pages\Auth\ForcePasswordChange;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordReplaced
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->must_change_password) {
            $forceUrl = ForcePasswordChange::getUrl();
            $forcePath = trim((string) parse_url($forceUrl, PHP_URL_PATH), '/');

            if (
                ! $request->is($forcePath)
                && ! $request->routeIs('filament.admin.auth.logout')
                && ! $request->is('livewire*')
            ) {
                return redirect()->to($forceUrl);
            }
        }

        return $next($request);
    }
}
