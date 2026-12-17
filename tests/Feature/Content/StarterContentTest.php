<?php

declare(strict_types=1);

use App\Domain\Booking\ServiceType;
use App\Domain\Content\Services\StarterContentService;
use App\Domain\Identity\Role;
use App\Domain\Offers\Services\DealCatalogService;
use App\Domain\Pricing\Services\PromotionResolver;
use App\Filament\Resources\Offers\Deals\Pages\ManageDeals;
use App\Models\Booking;
use App\Models\Deal;
use App\Models\Driver;
use App\Models\PaymentTransaction;
use App\Models\PricingRule;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleScheduleBlock;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed();
});

test('starter content installs cleanly in production, is idempotent, and never fabricates bookings, fleet, reviews, or prices', function (): void {
    $originalEnv = app()->environment();

    try {
        app()->detectEnvironment(fn (): string => 'production');

        $service = app(StarterContentService::class);
        $first = $service->install();

        expect($first['deals_created'])->toBeGreaterThanOrEqual(4)
            ->and($first['promotions_created'])->toBeGreaterThanOrEqual(2);

        // Zero prohibited operational/synthetic records created in production
        expect(Booking::count())->toBe(0)
            ->and(PaymentTransaction::count())->toBe(0)
            ->and(Review::count())->toBe(0)
            ->and(Vehicle::count())->toBe(0)
            ->and(Driver::count())->toBe(0)
            ->and(PricingRule::count())->toBe(0)
            ->and(VehicleScheduleBlock::count())->toBe(0);

        $dealCount = Deal::count();
        $promoCount = Promotion::count();

        // Idempotent second run (also via artisan command) creates zero duplicates
        $exitCode = Artisan::call('spinellanka:install-starter-content');
        expect($exitCode)->toBe(0)
            ->and(Deal::count())->toBe($dealCount)
            ->and(Promotion::count())->toBe($promoCount);

        // Starter deals cover all 4 services and are marked Sample
        foreach (ServiceType::cases() as $serviceType) {
            expect(Deal::where('service_type', $serviceType->value)->where('is_sample', true)->exists())->toBeTrue();
        }

        // Unverified sample promotions are visible for UI review but excluded from live checkout pricing in production
        $travelDate = Carbon::now('Asia/Colombo')->addDays(2);
        expect(app(PromotionResolver::class)->resolve(ServiceType::Ride, null, $travelDate))->toBeNull();

        // Owner verification promotes a sample package out of Sample status and prevents overwrite on re-seed
        app()->detectEnvironment(fn (): string => $originalEnv);

        $owner = User::factory()->create();
        $owner->assignRole(Role::OwnerAdmin->value);

        $sampleDeal = Deal::where('slug', 'starter-airport-pickup-cmb-colombo')->firstOrFail();
        expect($sampleDeal->isSampleUnverified())->toBeTrue();

        $this->get(route('deals.index'))
            ->assertOk()
            ->assertSee('Sample');

        Livewire::actingAs($owner)
            ->test(ManageDeals::class)
            ->callTableAction('verify_sample', $sampleDeal);

        $sampleDeal->refresh();
        $sampleDeal->update(['title' => 'Verified Colombo Airport Greeting']);

        expect($sampleDeal->is_sample)->toBeFalse()
            ->and($sampleDeal->verified_at)->not->toBeNull();

        // Re-running starter content installer does not reset or overwrite verified owner content
        $service->install();
        expect($sampleDeal->fresh()?->title)->toBe('Verified Colombo Airport Greeting')
            ->and($sampleDeal->fresh()?->is_sample)->toBeFalse();

        // Production DealCatalog still surfaces starter packages while StagingSyntheticFixtures remain blocked
        app()->detectEnvironment(fn (): string => 'production');
        expect(app(DealCatalogService::class)->getPublishedDeals()->pluck('slug')->all())
            ->toContain('starter-airport-pickup-cmb-colombo');
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});
