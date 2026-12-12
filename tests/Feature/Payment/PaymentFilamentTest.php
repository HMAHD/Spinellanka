<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Identity\Permission;
use App\Domain\Payment\Enums\PaymentMethod;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Filament\Resources\Operations\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Operations\Bookings\RelationManagers\PaymentTransactionsRelationManager;
use App\Filament\Resources\Operations\Payments\Pages\ManagePaymentTransactions;
use App\Filament\Resources\Operations\Payments\PaymentTransactionResource;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('staff with payment.view permission can view payment transactions ledger in filament', function (): void {
    $staff = User::factory()->create();
    $staff->givePermissionTo(Permission::PaymentView->value);

    $booking = Booking::factory()->create(['status' => BookingStatus::Confirmed]);
    PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 9900,
        'currency' => 'USD',
        'status' => PaymentStatus::Completed,
        'gateway_transaction_id' => 'GW-FILAMENT-01',
        'idempotency_key' => 'idemp-fil-01',
    ]);

    $this->actingAs($staff);

    expect(PaymentTransactionResource::canViewAny())->toBeTrue();
});

test('staff without permission is blocked from payment transactions ledger', function (): void {
    $staff = User::factory()->create();
    // No payment.view permission

    $this->actingAs($staff);

    expect(PaymentTransactionResource::canViewAny())->toBeFalse();
});

test('PaymentTransactionsRelationManager requires payment.view permission on ViewBooking', function (): void {
    $booking = Booking::factory()->create(['status' => BookingStatus::Confirmed]);
    $tx = PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 9900,
        'currency' => 'USD',
        'status' => PaymentStatus::Completed,
        'gateway_transaction_id' => 'GW-FIL-VIEW-01',
        'idempotency_key' => 'idemp-fil-view-01',
    ]);

    $bookingOnly = User::factory()->create();
    $bookingOnly->givePermissionTo(Permission::BookingView->value);
    $this->actingAs($bookingOnly);

    expect(PaymentTransactionsRelationManager::canViewForRecord(
        $booking,
        ViewBooking::class
    ))->toBeFalse();

    $paymentStaff = User::factory()->create();
    $paymentStaff->givePermissionTo([Permission::BookingView->value, Permission::PaymentView->value]);
    $this->actingAs($paymentStaff);

    expect(PaymentTransactionsRelationManager::canViewForRecord(
        $booking,
        ViewBooking::class
    ))->toBeTrue();

    Livewire::test(PaymentTransactionsRelationManager::class, [
        'ownerRecord' => $booking,
        'pageClass' => ViewBooking::class,
    ])
        ->assertCanSeeTableRecords([$tx])
        ->assertSee('GW-FIL-VIEW-01')
        ->assertSee('USD 99.00');
});

test('payment transaction table prioritizes essential ledger columns while hiding gateway metadata by default', function (): void {
    $staff = User::factory()->create();
    $staff->givePermissionTo(Permission::PaymentView->value);
    $this->actingAs($staff);

    $booking = Booking::factory()->create(['reference' => 'BKG-PAY-TBL1']);
    $tx = PaymentTransaction::create([
        'booking_id' => $booking->id,
        'payment_method' => PaymentMethod::OnlineCard,
        'payment_type' => PaymentType::Full,
        'amount_minor_units' => 15000,
        'currency' => 'USD',
        'status' => PaymentStatus::Completed,
        'gateway_transaction_id' => 'GW-PAY-TBL-01',
        'idempotency_key' => 'idemp-pay-tbl-01',
    ]);

    Livewire::test(ManagePaymentTransactions::class)
        ->assertTableColumnVisible('booking.reference')
        ->assertTableColumnVisible('amount_minor_units')
        ->assertTableColumnVisible('status')
        ->assertTableColumnVisible('created_at')
        ->assertCanNotRenderTableColumn('gateway_transaction_id')
        ->assertCanNotRenderTableColumn('payment_method')
        ->assertCanSeeTableRecords([$tx]);
});
