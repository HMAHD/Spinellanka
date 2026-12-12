<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\ServiceType;
use App\Models\Booking;
use App\Models\GuestAccessToken;
use App\Models\RideDetail;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ride booking views contain zero geolocation api calls or hidden device tracking state', function (): void {
    $viewsToScan = [
        resource_path('views/booking/ride/create.blade.php'),
        resource_path('views/booking/ride/vehicles.blade.php'),
        resource_path('views/booking/ride/contact.blade.php'),
        resource_path('views/booking/status.blade.php'),
    ];

    foreach ($viewsToScan as $path) {
        expect(file_exists($path))->toBeTrue("View file {$path} must exist.");

        $content = file_get_contents($path);

        expect($content)->not->toContain('navigator.geolocation')
            ->and($content)->not->toContain('getCurrentPosition')
            ->and($content)->not->toContain('watchPosition')
            ->and($content)->not->toContain('coords.latitude')
            ->and($content)->not->toContain('coords.longitude')
            ->and($content)->not->toContain('live-tracking')
            ->and($content)->not->toContain('driver-location-socket');
    }

    $appJs = file_get_contents(resource_path('js/app.js'));
    expect($appJs)->toContain('[data-booking-route-map]')
        ->and($appJs)->toContain('./booking-route-map.js')
        ->and($appJs)->not->toContain('navigator.geolocation');

    $mapJsPath = resource_path('js/booking-route-map.js');
    expect(file_exists($mapJsPath))->toBeTrue('resources/js/booking-route-map.js must exist.');
    $mapJs = (string) file_get_contents($mapJsPath);

    expect($mapJs)->toContain('watchPosition')
        ->and($mapJs)->toContain('clearWatch')
        ->and($mapJs)->toContain('pagehide');

    $markerFnStart = strpos($mapJs, 'const setupActiveRideDeviceMarker');
    expect($markerFnStart)->not->toBeFalse();
    $markerFnEnd = strpos($mapJs, '// END setupActiveRideDeviceMarker', (int) $markerFnStart);
    $markerFn = $markerFnEnd !== false
        ? substr($mapJs, (int) $markerFnStart, $markerFnEnd - (int) $markerFnStart)
        : substr($mapJs, (int) $markerFnStart, 4000);

    expect($markerFn)->not->toContain('fetch(')
        ->and($markerFn)->not->toContain('XMLHttpRequest')
        ->and($markerFn)->not->toContain('sendBeacon')
        ->and($markerFn)->not->toContain('localStorage')
        ->and($markerFn)->not->toContain('sessionStorage')
        ->and($markerFn)->not->toContain('route.preview')
        ->and($markerFn)->not->toContain('tileLayer')
        ->and($markerFn)->not->toContain('setView')
        ->and($markerFn)->not->toContain('panTo')
        ->and($markerFn)->not->toContain('flyTo')
        ->and($markerFn)->not->toContain('fitBounds');
});

test('status view exposes the narrow presentation boundary with text fallback and active-ride opt-in scoping', function (): void {
    $statusView = (string) file_get_contents(resource_path('views/booking/status.blade.php'));
    $partialView = (string) file_get_contents(resource_path('views/partials/booking-route-map.blade.php'));

    expect($statusView)->toContain("@include('partials.booking-route-map'")
        ->and($partialView)->toContain('data-booking-route-map')
        ->and($partialView)->toContain('id="{{ $elementId }}"')
        ->and($partialView)->toContain('data-origin=')
        ->and($partialView)->toContain('data-destination=')
        ->and($partialView)->toContain('data-stops=')
        ->and($partialView)->toContain('data-active-ride=')
        ->and($partialView)->toContain('route-text-itinerary');
});

test('active ride device marker button renders strictly on confirmed or in-progress ride status links', function (): void {
    $this->seed();
    $now = Carbon::now('Asia/Colombo')->addDays(2);

    $pendingBooking = Booking::factory()->create([
        'service_type' => ServiceType::Ride,
        'status' => BookingStatus::Submitted,
    ]);
    RideDetail::create([
        'booking_id' => $pendingBooking->id,
        'pickup_time' => $now,
        'origin_text' => 'Colombo Fort',
        'destination_text' => 'Galle Fort',
        'has_return' => false,
        'passenger_count' => 2,
        'luggage_count' => 2,
        'total_waiting_minutes' => 0,
    ]);
    $pendingToken = GuestAccessToken::generateToken();
    GuestAccessToken::create([
        'booking_id' => $pendingBooking->id,
        'token_hash' => GuestAccessToken::hashToken($pendingToken),
        'purpose' => 'guest_access',
        'expires_at' => $now->copy()->addDays(10),
    ]);

    $this->get(route('booking.status', ['reference' => $pendingBooking->reference, 'token' => $pendingToken]))
        ->assertOk()
        ->assertSee('<meta name="referrer" content="origin">', false)
        ->assertSee('data-active-ride="0"', false)
        ->assertDontSee('data-device-location-toggle', false);

    $confirmedBooking = Booking::factory()->create([
        'service_type' => ServiceType::Ride,
        'status' => BookingStatus::Confirmed,
    ]);
    RideDetail::create([
        'booking_id' => $confirmedBooking->id,
        'pickup_time' => $now,
        'origin_text' => 'Colombo Fort',
        'destination_text' => 'Kandy Lake',
        'has_return' => false,
        'passenger_count' => 2,
        'luggage_count' => 2,
        'total_waiting_minutes' => 0,
    ]);
    $confirmedToken = GuestAccessToken::generateToken();
    GuestAccessToken::create([
        'booking_id' => $confirmedBooking->id,
        'token_hash' => GuestAccessToken::hashToken($confirmedToken),
        'purpose' => 'guest_access',
        'expires_at' => $now->copy()->addDays(10),
    ]);

    $this->get(route('booking.status', ['reference' => $confirmedBooking->reference, 'token' => $confirmedToken]))
        ->assertOk()
        ->assertSee('<meta name="referrer" content="origin">', false)
        ->assertSee('data-active-ride="1"', false)
        ->assertSee('data-device-location-toggle', false)
        ->assertSee('Show my position')
        ->assertSee('browser-local only');
});

test('ride views do not contain hidden client coordinate inputs or device tracking inputs', function (): void {
    $createView = file_get_contents(resource_path('views/booking/ride/create.blade.php'));

    expect($createView)->not->toContain('type="hidden" name="user_latitude"')
        ->and($createView)->not->toContain('type="hidden" name="user_longitude"')
        ->and($createView)->not->toContain('name="current_location"')
        ->and($createView)->toContain('origin_place_id')
        ->and($createView)->toContain('destination_place_id');
});
