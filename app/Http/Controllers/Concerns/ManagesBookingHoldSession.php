<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Domain\Availability\Services\AvailabilityService;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait ManagesBookingHoldSession
{
    /**
     * Release the active checkout hold owned strictly by the caller's session.
     * Ignores any request payload tokens so one traveler cannot release another's hold.
     *
     * @param  array<int, string>  $extraForgetKeys
     */
    protected function releaseSessionHold(
        Request $request,
        AvailabilityService $availabilityService,
        string $holdSessionKey,
        string $criteriaSessionKey,
        string $vehiclesRoute,
        string $createRoute,
        array $extraForgetKeys = [],
    ): RedirectResponse {
        $holdSession = $request->session()->get($holdSessionKey);

        if (is_array($holdSession)) {
            foreach (['plain_token', 'return_plain_token'] as $tokenKey) {
                $plainToken = $holdSession[$tokenKey] ?? null;
                if (is_string($plainToken) && $plainToken !== '') {
                    try {
                        $availabilityService->releaseHold($plainToken, 'traveler_released');
                    } catch (\Throwable) {
                        // Idempotent cleanup if the hold already expired, converted, or released
                    }
                }
            }
        }

        $request->session()->forget(array_merge([$holdSessionKey], $extraForgetKeys));

        $targetRoute = $request->session()->has($criteriaSessionKey) ? $vehiclesRoute : $createRoute;

        return redirect()->route($targetRoute)
            ->with('status', 'Checkout hold released. Choose another vehicle or adjust your search.');
    }

    protected function isSyntheticVehicleBlocked(Vehicle $vehicle): bool
    {
        return app()->isProduction() && $vehicle->isSyntheticStagingRecord();
    }

    protected function parseSafeColomboDate(mixed $dateValue, string $time = '10:00'): ?Carbon
    {
        if (! is_string($dateValue) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateValue)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i', "{$dateValue} {$time}", 'Asia/Colombo');
        } catch (\Throwable) {
            return null;
        }
    }

    protected function sanitizeQueryText(mixed $value, int $maxLength = 200): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim(strip_tags($value));

        return $trimmed !== '' ? mb_substr($trimmed, 0, $maxLength) : null;
    }
}
