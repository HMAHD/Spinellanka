<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('prefills safe GET launcher query inputs across all four booking creation forms', function (): void {
    $now = Carbon::parse('2026-12-10 10:00:00', 'Asia/Colombo');
    Carbon::setTestNow($now);
    $futureDate = $now->copy()->addDays(4)->format('Y-m-d');
    $futureReturn = $now->copy()->addDays(7)->format('Y-m-d');

    $this->get(route('booking.ride', [
        'origin' => 'Colombo Fort',
        'destination' => 'Galle Fort',
        'date' => $futureDate,
    ]))->assertOk()
        ->assertSee('Colombo Fort')
        ->assertSee('Galle Fort')
        ->assertSee($futureDate);

    $this->get(route('booking.rent', [
        'pickup_location_type' => 'airport',
        'pickup_date' => $futureDate,
        'pickup_time' => '09:30',
        'return_date' => $futureReturn,
        'return_time' => '15:00',
        'passenger_count' => 4,
        'luggage_count' => 3,
    ]))->assertOk()
        ->assertSee($futureDate)
        ->assertSee($futureReturn)
        ->assertSee('09:30')
        ->assertSee('15:00')
        ->assertSee('Bandaranaike International Airport');

    $this->get(route('booking.airport-transfer', [
        'origin' => 'Kandy Lake',
        'airport' => 'CMB',
        'date' => $futureDate,
        'departure_time' => '19:45',
        'passenger_count' => 3,
        'luggage_count' => 4,
    ]))->assertOk()
        ->assertSee('Kandy Lake')
        ->assertSee($futureDate)
        ->assertSee('19:45');

    $this->get(route('booking.airport-pickup', [
        'airport' => 'CMB',
        'destination' => 'Mirissa Bay',
        'date' => $futureDate,
        'arrival_time' => '06:15',
        'passenger_count' => 5,
        'luggage_count' => 4,
    ]))->assertOk()
        ->assertSee('Mirissa Bay')
        ->assertSee($futureDate)
        ->assertSee('06:15');
});
