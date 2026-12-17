<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Identity\Permission;
use App\Domain\Identity\Role;
use App\Filament\Resources\Catalog\Drivers\Pages\ManageDrivers;
use App\Filament\Resources\Catalog\Vehicles\Pages\EditVehicle;
use App\Filament\Resources\Offers\Deals\Pages\ManageDeals;
use App\Filament\Resources\Offers\Promotions\Pages\ManagePromotions;
use App\Filament\Resources\Offers\Reviews\Pages\ManageReviews;
use App\Models\Booking;
use App\Models\Deal;
use App\Models\Driver;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create([
        'token_version' => 1,
    ]);
    $this->owner->assignRole(Role::OwnerAdmin->value);

    $this->staff = User::factory()->create([
        'token_version' => 1,
    ]);
    $this->staff->assignRole(Role::Staff->value);
    // Staff role does not have Permission::OffersManage ('offers.manage')
});

test('unprivileged staff cannot access deals, promotions, or reviews management', function (): void {
    $this->actingAs($this->staff);

    Livewire::test(ManageDeals::class)
        ->assertForbidden();

    Livewire::test(ManagePromotions::class)
        ->assertForbidden();

    Livewire::test(ManageReviews::class)
        ->assertForbidden();
});

test('authorized owner can access and manage deals', function (): void {
    $this->actingAs($this->owner);

    Livewire::test(ManageDeals::class)
        ->assertSuccessful()
        ->callAction('create', data: [
            'title' => 'Ella Scenic Train & Private Return',
            'slug' => 'ella-scenic-train-private-return',
            'service_type' => ServiceType::Ride->value,
            'summary' => 'Chauffeured pickup from Ella station and scenic highway return.',
            'description_markdown' => 'Detailed itinerary covering Ella gap and Ravana falls.',
            'preset_payload' => ['destination' => 'Ella'],
            'status' => DealStatus::Published->value,
            'is_featured' => true,
            'priority' => 10,
        ])
        ->assertHasNoActionErrors();

    expect(Deal::where('slug', 'ella-scenic-train-private-return')->exists())->toBeTrue();
});

test('authorized owner can access and manage promotions', function (): void {
    $this->actingAs($this->owner);

    Livewire::test(ManagePromotions::class)
        ->assertSuccessful()
        ->callAction('create', data: [
            'name' => 'Early Bird 10%',
            'explanation' => 'Advance booking promotion for early travelers.',
            'scope' => PromotionScope::Global->value,
            'discount_type' => PromotionDiscountType::PercentageBasisPoints->value,
            'discount_value' => 1000,
            'currency' => 'USD',
            'status' => PromotionStatus::Active->value,
            'priority' => 5,
        ])
        ->assertHasNoActionErrors();

    expect(Promotion::where('name', 'Early Bird 10%')->exists())->toBeTrue();
});

test('authorized owner can moderate reviews and toggle featured status', function (): void {
    $this->actingAs($this->owner);

    $booking = Booking::factory()->create();
    $review = Review::factory()->create([
        'booking_id' => $booking->id,
        'traveler_name' => 'Oliver Queen',
        'rating' => 5,
        'review_text' => 'Outstanding service from start to finish.',
        'status' => ReviewStatus::PendingModeration,
        'is_featured' => false,
    ]);

    Livewire::test(ManageReviews::class)
        ->assertSuccessful()
        ->callTableAction('approve', $review)
        ->assertHasNoTableActionErrors();

    $review->refresh();
    expect($review->status)->toBe(ReviewStatus::Published)
        ->and($review->moderated_by_user_id)->toBe($this->owner->id)
        ->and($review->moderated_at)->not->toBeNull();

    // Toggle featured
    Livewire::test(ManageReviews::class)
        ->callTableAction('toggle_featured', $review)
        ->assertHasNoTableActionErrors();

    $review->refresh();
    expect($review->is_featured)->toBeTrue();
});

test('deal, promotion, and review tables keep essential columns visible and filter cleanly by status', function (): void {
    $this->actingAs($this->owner);

    $deal = Deal::factory()->create(['title' => 'Active Deal', 'status' => DealStatus::Published]);
    $draftDeal = Deal::factory()->create(['title' => 'Draft Deal', 'status' => DealStatus::Draft]);

    Livewire::test(ManageDeals::class)
        ->assertTableColumnVisible('title')
        ->assertTableColumnVisible('service_type')
        ->assertTableColumnVisible('status')
        ->assertCanNotRenderTableColumn('published_at')
        ->filterTable('status', DealStatus::Published->value)
        ->assertCanSeeTableRecords([$deal])
        ->assertCanNotSeeTableRecords([$draftDeal]);

    $promo = Promotion::factory()->create(['name' => 'Spring Promo', 'status' => PromotionStatus::Active]);
    $draftPromo = Promotion::factory()->create(['name' => 'Draft Promo', 'status' => PromotionStatus::Draft]);

    Livewire::test(ManagePromotions::class)
        ->assertTableColumnVisible('name')
        ->assertTableColumnVisible('status')
        ->assertCanNotRenderTableColumn('starts_at')
        ->filterTable('status', PromotionStatus::Active->value)
        ->assertCanSeeTableRecords([$promo])
        ->assertCanNotSeeTableRecords([$draftPromo]);

    $booking = Booking::factory()->create();
    $review = Review::factory()->create(['booking_id' => $booking->id, 'status' => ReviewStatus::Published]);

    Livewire::test(ManageReviews::class)
        ->assertTableColumnVisible('traveler_name')
        ->assertTableColumnVisible('rating')
        ->assertTableColumnVisible('status')
        ->assertCanNotRenderTableColumn('review_text')
        ->assertCanNotRenderTableColumn('submitted_at');
});

test('owner uploads an approved deal photo and removes it from public cards', function (): void {
    Storage::fake('public');
    $this->actingAs($this->owner);
    $deal = Deal::factory()->create(['service_type' => ServiceType::AirportPickup, 'status' => DealStatus::Published,
        'published_at' => now()->subDay(), 'expires_at' => now()->addWeek(), 'image_path' => null]);
    Livewire::test(ManageDeals::class)
        ->callTableAction('edit', $deal, data: [
            'deal_photo' => UploadedFile::fake()->image('pickup.jpg', 600, 360),
            'image_alt' => 'Airport arrivals lounge',
            'image_approver' => 'Owner', 'image_approved_at' => now()->format('Y-m-d H:i:s'),
        ])->assertHasNoTableActionErrors();
    $path = $deal->refresh()->image_path;
    expect($path)->toStartWith('storage/deals/');
    Storage::disk('public')->assertExists(substr($path, 8));
    $this->get('/deals')->assertSee($path, false);
    $this->get('/services/airport_pickup')->assertSee($path, false);
    Livewire::test(ManageDeals::class)->callTableAction('edit', $deal, data: ['remove_photo' => true])->assertHasNoTableActionErrors();
    expect($deal->refresh()->image_path)->toBeNull();
    $this->get('/deals')->assertDontSee($path, false);
});

test('vehicle editor queues new vehicle photos privately for approval', function (): void {
    Storage::fake('local');
    $this->actingAs($this->owner);
    $vehicle = Vehicle::factory()->create();
    Livewire::test(EditVehicle::class, ['record' => $vehicle->getRouteKey()])
        ->fillForm(['new_photos' => [UploadedFile::fake()->image('car.jpg', 500, 300)]])
        ->call('save')->assertHasNoFormErrors();
    $photo = $vehicle->media()->sole();
    expect($photo->is_approved)->toBeFalse()->and($photo->disk)->toBe('local');
    Storage::disk('local')->assertExists($photo->file_path);
});

test('owner adds promotion artwork and an approved traveler avatar', function (): void {
    Storage::fake('public');
    $this->actingAs($this->owner);
    $promo = Promotion::factory()->create(['status' => PromotionStatus::Active, 'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek()]);
    Livewire::test(ManagePromotions::class)->callTableAction('edit', $promo, data: [
        'artwork_path' => UploadedFile::fake()->image('offer.jpg'),
    ])->assertHasNoTableActionErrors();
    expect($promo->refresh()->artwork_path)->toStartWith('promotions/');
    $this->get('/deals')->assertSee($promo->artwork_path, false);
    $review = Review::factory()->create(['service_type' => ServiceType::Ride, 'status' => ReviewStatus::Published]);
    Livewire::test(ManageReviews::class)->callTableAction('edit', $review, data: [
        'avatar_path' => UploadedFile::fake()->image('avatar.jpg'),
    ])->assertHasNoTableActionErrors();
    expect($review->refresh()->avatar_path)->toStartWith('reviews/');
    $this->get('/services/ride')->assertSee($review->avatar_path, false);
});

test('driver portrait changes retain private contact fields', function (): void {
    Storage::fake('public');
    $driver = Driver::factory()->create();
    $phone = $driver->phone;
    Livewire::actingAs($this->owner)->test(ManageDrivers::class)
        ->callTableAction('edit', $driver, data: [
            'portrait_path' => UploadedFile::fake()->image('portrait.jpg'),
        ])->assertHasNoTableActionErrors();
    expect($driver->refresh()->phone)->toBe($phone)
        ->and($driver->portrait_path)->toStartWith('drivers/portraits/');
    Storage::disk('public')->assertExists($driver->portrait_path);
});
