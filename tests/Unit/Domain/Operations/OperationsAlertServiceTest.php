<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Operations;

use App\Domain\Availability\Enums\ScheduleBlockKind;
use App\Domain\Availability\Enums\ScheduleBlockStatus;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ProposalStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Messaging\Enums\MessageDeliveryStatus;
use App\Domain\Operations\Enums\OperationalAlertSeverity;
use App\Domain\Operations\Services\OperationsAlertService;
use App\Models\AirportPickupDetail;
use App\Models\Booking;
use App\Models\MessageDelivery;
use App\Models\Proposal;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->alertService = app(OperationsAlertService::class);
});

test('alert service detects overlapping schedule conflicts on vehicle', function (): void {
    $vehicle = Vehicle::factory()->create(['public_name' => 'HiAce High Roof']);

    $now = Carbon::now('Asia/Colombo')->addHours(2);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now,
        'ends_at' => $now->copy()->addHours(3),
        'effective_start' => $now,
        'effective_end' => $now->copy()->addHours(3),
        'group_id' => 'grp-1',
        'blocks_availability' => true,
    ]);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::Maintenance,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now->copy()->addHour(),
        'ends_at' => $now->copy()->addHours(4),
        'effective_start' => $now->copy()->addHour(),
        'effective_end' => $now->copy()->addHours(4),
        'group_id' => 'grp-2',
        'blocks_availability' => true,
    ]);

    $conflicts = $this->alertService->getConflictAlerts();
    expect($conflicts)->not->toBeEmpty();
    expect($conflicts[0]->severity)->toBe(OperationalAlertSeverity::Critical);
    expect($conflicts[0]->title)->toContain('Schedule Conflict');
});

test('alert service detects conflict between grouped booking block and ungrouped maintenance block', function (): void {
    $vehicle = Vehicle::factory()->create(['public_name' => 'KDH Super GL']);

    $now = Carbon::now('Asia/Colombo')->addHours(2);

    // Grouped block (e.g. Return Ride Leg 1)
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now,
        'ends_at' => $now->copy()->addHours(3),
        'effective_start' => $now,
        'effective_end' => $now->copy()->addHours(3),
        'group_id' => 'grp-return-101',
        'blocks_availability' => true,
    ]);

    // Ungrouped maintenance block (group_id = null) overlapping
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::Maintenance,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now->copy()->addHour(),
        'ends_at' => $now->copy()->addHours(4),
        'effective_start' => $now->copy()->addHour(),
        'effective_end' => $now->copy()->addHours(4),
        'group_id' => null,
        'blocks_availability' => true,
    ]);

    $conflicts = $this->alertService->getConflictAlerts();
    expect($conflicts)->toHaveCount(1)
        ->and($conflicts[0]->severity)->toBe(OperationalAlertSeverity::Critical);
});

test('alert service detects imminent checkout and proposal deadlines', function (): void {
    // 1. Imminent checkout hold block expiring in 3 minutes
    $vehicle = Vehicle::factory()->create();
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'kind' => ScheduleBlockKind::CheckoutHold,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => Carbon::now('Asia/Colombo'),
        'ends_at' => Carbon::now('Asia/Colombo')->addHours(1),
        'effective_start' => Carbon::now('Asia/Colombo'),
        'effective_end' => Carbon::now('Asia/Colombo')->addHours(1),
        'expires_at' => Carbon::now('Asia/Colombo')->addMinutes(3),
        'blocks_availability' => true,
    ]);

    // 2. Proposal expiring in 45 minutes
    $booking = Booking::factory()->create(['status' => BookingStatus::UnderReview]);
    Proposal::factory()->create([
        'booking_id' => $booking->id,
        'status' => ProposalStatus::Sent,
        'expires_at' => Carbon::now('Asia/Colombo')->addMinutes(45),
    ]);

    $deadlines = $this->alertService->getDeadlineAlerts();
    expect($deadlines)->toHaveCount(2);
    expect($deadlines[0]->severity)->toBe(OperationalAlertSeverity::Warning);
});

test('alert service detects unassigned confirmed chauffeured trips within 48 hours', function (): void {
    $vehicle = Vehicle::factory()->create();

    $serviceDate = Carbon::now('Asia/Colombo')->addHours(24);

    $booking = Booking::factory()->create([
        'vehicle_id' => $vehicle->id,
        'service_type' => ServiceType::AirportPickup->value,
        'status' => BookingStatus::Confirmed,
        'assigned_driver_id' => null,
    ]);

    AirportPickupDetail::create([
        'booking_id' => $booking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL-102',
        'arrival_time' => $serviceDate,
        'passenger_count' => 2,
        'luggage_count' => 2,
        'destination_text' => 'Colombo City Center',
    ]);

    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $vehicle->id,
        'source_type' => Booking::class,
        'source_id' => $booking->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $serviceDate,
        'ends_at' => $serviceDate->copy()->addHours(2),
        'effective_start' => $serviceDate,
        'effective_end' => $serviceDate->copy()->addHours(2),
        'blocks_availability' => true,
    ]);

    $unassigned = $this->alertService->getUnassignedTripAlerts();
    expect($unassigned)->toHaveCount(1);
    expect($unassigned[0]->severity)->toBe(OperationalAlertSeverity::Critical);
    expect($unassigned[0]->title)->toContain('Unassigned Chauffeured Trip');
});

test('alert service detects delivery failures and stale requests', function (): void {
    // Stale request older than 24h
    Booking::factory()->create([
        'status' => BookingStatus::Submitted,
        'created_at' => Carbon::now('Asia/Colombo')->subHours(30),
    ]);

    // Message delivery failure
    MessageDelivery::factory()->create([
        'status' => MessageDeliveryStatus::Failed,
    ]);

    $stale = $this->alertService->getStaleRequestAlerts();
    expect($stale)->toHaveCount(1);

    $failures = $this->alertService->getDeliveryFailureAlerts();
    expect($failures)->toHaveCount(1);
});

test('alert service bounds conflicts and unassigned trips to time window and caps each category at 10 and aggregate at 50', function (): void {
    $now = Carbon::now('Asia/Colombo');

    // Out-of-window conflict (20 days ago) should be excluded when checking current 48h window
    $oldVeh = Vehicle::factory()->create();
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $oldVeh->id,
        'kind' => ScheduleBlockKind::ConfirmedBooking,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now->copy()->subDays(20),
        'ends_at' => $now->copy()->subDays(20)->addHours(2),
        'effective_start' => $now->copy()->subDays(20),
        'effective_end' => $now->copy()->subDays(20)->addHours(2),
        'blocks_availability' => true,
    ]);
    VehicleScheduleBlock::factory()->create([
        'vehicle_id' => $oldVeh->id,
        'kind' => ScheduleBlockKind::Maintenance,
        'status' => ScheduleBlockStatus::Active,
        'starts_at' => $now->copy()->subDays(20)->addMinutes(30),
        'ends_at' => $now->copy()->subDays(20)->addHours(3),
        'effective_start' => $now->copy()->subDays(20)->addMinutes(30),
        'effective_end' => $now->copy()->subDays(20)->addHours(3),
        'blocks_availability' => true,
    ]);

    // 12 in-window conflicts -> cap at 10
    for ($i = 0; $i < 12; $i++) {
        $v = Vehicle::factory()->create();
        $slotStart = $now->copy()->addHours(2 + $i);
        VehicleScheduleBlock::factory()->create([
            'vehicle_id' => $v->id,
            'kind' => ScheduleBlockKind::ConfirmedBooking,
            'status' => ScheduleBlockStatus::Active,
            'starts_at' => $slotStart,
            'ends_at' => $slotStart->copy()->addHours(2),
            'effective_start' => $slotStart,
            'effective_end' => $slotStart->copy()->addHours(2),
            'group_id' => "grp-c1-{$i}",
            'blocks_availability' => true,
        ]);
        VehicleScheduleBlock::factory()->create([
            'vehicle_id' => $v->id,
            'kind' => ScheduleBlockKind::Maintenance,
            'status' => ScheduleBlockStatus::Active,
            'starts_at' => $slotStart->copy()->addMinutes(30),
            'ends_at' => $slotStart->copy()->addHours(3),
            'effective_start' => $slotStart->copy()->addMinutes(30),
            'effective_end' => $slotStart->copy()->addHours(3),
            'group_id' => "grp-c2-{$i}",
            'blocks_availability' => true,
        ]);
    }

    // Out-of-window unassigned trip (5 days away) + 12 in-window unassigned trips -> cap at 10
    $farBooking = Booking::factory()->create([
        'status' => BookingStatus::Confirmed,
        'service_type' => ServiceType::AirportPickup->value,
        'assigned_driver_id' => null,
    ]);
    AirportPickupDetail::create([
        'booking_id' => $farBooking->id,
        'airport' => 'CMB',
        'flight_number' => 'UL-FAR',
        'arrival_time' => $now->copy()->addDays(5),
        'passenger_count' => 1,
        'luggage_count' => 1,
        'destination_text' => 'Kandy',
    ]);

    for ($i = 0; $i < 12; $i++) {
        $b = Booking::factory()->create([
            'status' => BookingStatus::Confirmed,
            'service_type' => ServiceType::AirportPickup->value,
            'assigned_driver_id' => null,
        ]);
        AirportPickupDetail::create([
            'booking_id' => $b->id,
            'airport' => 'CMB',
            'flight_number' => "UL-{$i}",
            'arrival_time' => $now->copy()->addHours(4 + $i),
            'passenger_count' => 1,
            'luggage_count' => 1,
            'destination_text' => 'Colombo',
        ]);
    }

    // 12 deadlines + 12 stale requests + 12 failed deliveries -> cap at 10 each
    for ($i = 0; $i < 12; $i++) {
        $propBooking = Booking::factory()->create(['status' => BookingStatus::UnderReview]);
        Proposal::factory()->create([
            'booking_id' => $propBooking->id,
            'status' => ProposalStatus::Sent,
            'expires_at' => $now->copy()->addMinutes(20 + $i),
        ]);

        Booking::factory()->create([
            'status' => BookingStatus::Submitted,
            'created_at' => $now->copy()->subHours(26 + $i),
        ]);

        MessageDelivery::factory()->create([
            'booking_id' => $propBooking->id,
            'status' => MessageDeliveryStatus::Failed,
            'recipient_identifier' => "+447700900{$i}99",
            'last_error_message' => "RAW_TWILIO_ERR_{$i}",
        ]);
    }

    expect($this->alertService->getConflictAlerts($now, $now->copy()->addHours(48)))->toHaveCount(10);
    expect($this->alertService->getUnassignedTripAlerts($now, $now->copy()->addHours(48)))->toHaveCount(10);
    expect($this->alertService->getDeadlineAlerts())->toHaveCount(10);
    expect($this->alertService->getStaleRequestAlerts())->toHaveCount(10);
    expect($this->alertService->getDeliveryFailureAlerts())->toHaveCount(10);

    // Aggregate with limitPerCategory = 15 produces 75 candidates -> capped at 50, Critical before Warning, ordered by sortAt
    $aggregate = $this->alertService->getActiveAlerts($now, $now->copy()->addHours(48), 15);
    expect($aggregate)->toHaveCount(50);

    $seenWarning = false;
    foreach ($aggregate as $idx => $item) {
        expect($item->sortAt)->not->toBeNull();
        if ($item->severity === OperationalAlertSeverity::Warning) {
            $seenWarning = true;
        }
        if ($seenWarning) {
            expect($item->severity)->not->toBe(OperationalAlertSeverity::Critical);
        }
        if ($idx > 0 && $aggregate[$idx - 1]->severity === $item->severity) {
            expect($aggregate[$idx - 1]->sortAt->lte($item->sortAt))->toBeTrue();
        }
    }
});

test('failed delivery alert redacts raw recipient identifier and raw provider error', function (): void {
    $booking = Booking::factory()->create(['reference' => 'BKG-REDACT1']);

    MessageDelivery::factory()->create([
        'booking_id' => $booking->id,
        'status' => MessageDeliveryStatus::Failed,
        'recipient_identifier' => '+447911123456',
        'last_error_message' => 'SMTP 535 Authentication credentials invalid secret_token_abc',
    ]);

    $failures = $this->alertService->getDeliveryFailureAlerts();
    expect($failures)->toHaveCount(1)
        ->and($failures[0]->description)->toContain('BKG-REDACT1')
        ->and($failures[0]->description)->not->toContain('+447911123456')
        ->and($failures[0]->description)->not->toContain('secret_token_abc')
        ->and($failures[0]->description)->not->toContain('SMTP 535');
});
