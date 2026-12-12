<?php

use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\Enums\ReviewSource;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Content\Services\StarterContentService;
use App\Domain\Identity\Role as StaffRole;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\Deal;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\StagingSyntheticFixturesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('renders the public home page', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Sri Lanka, driven around you.')
        ->assertSee('Ride')
        ->assertSee('Rent')
        ->assertSee('Airport Transfer')
        ->assertSee('Airport Pickup')
        ->assertDontSee('Trustpilot');
});

it('styles the utility bar and responsive mobile service navigation', function (): void {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    $this->assertMatchesRegularExpression('/\.site-utility-bar\s*\{[^}]*background\s*:/s', $css);
    $this->assertMatchesRegularExpression('/\.site-utility-inner\s*\{[^}]*display\s*:\s*flex/s', $css);
    $this->assertMatchesRegularExpression('/\.mobile-service-bar\s*\{[^}]*display\s*:\s*none/s', $css);
    $this->assertMatchesRegularExpression(
        '/@media\s*\(max-width:\s*52rem\)\s*\{.*?\.mobile-service-bar\s*\{[^}]*display\s*:\s*flex[^}]*overflow-x\s*:\s*auto/s',
        $css,
    );
});

it('carries a homepage service draft into the real booking form', function (string $service, array $draft, string $visible): void {
    $this->post(route('booking.start', ['service' => $service]), $draft)
        ->assertRedirect(route('booking.'.$service));

    $this->get(route('booking.'.$service))
        ->assertOk()
        ->assertSee($visible);
})->with([
    'ride' => ['ride', ['origin_text' => 'Colombo Fort', 'destination_text' => 'Galle Fort'], 'Colombo Fort'],
    'pickup' => ['airport-pickup', ['destination_text' => 'Kandy Lake'], 'Kandy Lake'],
    'transfer' => ['airport-transfer', ['origin_text' => 'Galle Fort'], 'Galle Fort'],
    'rent' => ['rent', ['pickup_location_text' => 'Airport collection'], 'Airport collection'],
]);

it('opens every approved service page', function (ServiceType $service): void {
    $this->get(route('services.show', ['service' => $service->value]))
        ->assertOk()
        ->assertSee($service->label())
        ->assertSee($service->summary());
})->with(ServiceType::cases());

it('rejects unsupported service names', function (): void {
    $this->get('/services/not-a-service')->assertNotFound();
});

it('redirects service selection request to the corresponding service page', function (ServiceType $service): void {
    $this->get(route('services.choose', ['service' => $service->value]))
        ->assertRedirect(route('services.show', ['service' => $service->value]));
})->with(ServiceType::cases());

it('rejects invalid or missing service choices with 404', function (): void {
    $this->get(route('services.choose', ['service' => 'invalid-choice']))
        ->assertNotFound();

    $this->get(route('services.choose'))
        ->assertNotFound();
});

it('contains no invented fleet facts or pricing promises on public pages', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Select your service above or check real vehicle availability for your travel dates.')
        ->assertDontSee('No service preselected.')
        ->assertDontSee('class="hero-truth-list"', false)
        ->assertDontSee('Pricing, availability, and booking actions arrive only with verified fleet and provider data.')
        ->assertDontSee('Toyota')
        ->assertDontSee('Prius')
        ->assertDontSee('$');
});

it('selects Ride by default on home launcher with simplified service CTA labels', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-hero-service="ride"', false)
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('id="home-launcher-form" method="GET"', false)
        ->assertSee('Check Available Vehicles')
        ->assertSee('Book a Ride')
        ->assertSee('Rent a Vehicle')
        ->assertSee('Book Airport Transfer')
        ->assertSee('Book Airport Pickup');
});

it('removes the More dropdown from header navigation and wires conditional WhatsApp link safely', function (): void {
    app(SiteSettingsService::class)->saveGroup('contact', [
        'contact.whatsapp' => '',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('id="more-menu"', false)
        ->assertDontSee('data-nav-dropdown', false)
        ->assertDontSee('data-header-whatsapp', false)
        ->assertSeeInOrder(['Ride', 'Rent', 'Airport Transfer', 'Airport Pickup', 'Offers', 'Our Fleet']);

    app(SiteSettingsService::class)->saveGroup('contact', [
        'contact.whatsapp' => '+94 71 377 8888',
    ]);
    app(SiteSettingsService::class)->saveGroup('whatsapp', [
        'whatsapp.system_user_token' => 'EAA_SECRET_META_TOKEN_NEVER_EXPOSE',
        'whatsapp.phone_number_id' => '987654321098765',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-header-whatsapp', false)
        ->assertSee('href="https://wa.me/94713778888"', false)
        ->assertDontSee('EAA_SECRET_META_TOKEN_NEVER_EXPOSE')
        ->assertDontSee('987654321098765');
});

it('displays verified registration numbers in footer and dedicated credits page', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('SLTDA Registration:')
        ->assertSee('SLTDA/SQA/PRO/TA/01174')
        ->assertSee('Company Registration:')
        ->assertSee('PV00302197')
        ->assertSee(route('legal.credits'), false);

    $this->get(route('legal.credits'))
        ->assertOk()
        ->assertSee('Destination photography &amp; asset credits', false)
        ->assertSee('Wikimedia Commons');
});

it('ensures service pages show pending status and no mock pricing', function (ServiceType $service): void {
    $this->get(route('services.show', ['service' => $service->value]))
        ->assertOk()
        ->assertSee('Pending until staff confirmation')
        ->assertDontSee('Toyota')
        ->assertDontSee('Prius')
        ->assertDontSee('$');
})->with(ServiceType::cases());

it('ensures skip-link target exists with accessible focus on home', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="#page-title"', false)
        ->assertSee('id="page-title"', false);
});

it('ensures skip-link target exists with accessible focus on service pages', function (ServiceType $service): void {
    $this->get(route('services.show', ['service' => $service->value]))
        ->assertOk()
        ->assertSee('href="#page-title"', false)
        ->assertSee('id="page-title"', false);
})->with(ServiceType::cases());

it('renders service navigation links in approved presentation order with brand logos', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Ride', 'Rent', 'Airport Transfer', 'Airport Pickup'])
        ->assertSee('images/brand/spinellanka_logo.png', false)
        ->assertSee('images/brand/logo4.png', false)
        ->assertSee('favicon.svg', false);
});

it('homepage renders the marketplace hero and service order', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-marketplace-hero', false)
        ->assertSee('data-booking-launcher', false)
        ->assertSeeInOrder(['Ride', 'Rent', 'Airport Transfer', 'Airport Pickup'])
        ->assertDontSee('Instant Confirmation')
        ->assertDontSee('Live Flight Tracking');
});

it('service action planner precedes inventory, reviews, and process', function (): void {
    $promo = Promotion::factory()->create([
        'code' => 'PROD-SVC-10',
        'name' => 'Coastal Launch Offer',
        'scope' => PromotionScope::Service,
        'service_type' => ServiceType::Ride,
        'discount_type' => PromotionDiscountType::PercentageBasisPoints,
        'discount_value' => 1000,
        'currency' => 'USD',
        'status' => PromotionStatus::Active,
    ]);

    Deal::factory()->create([
        'slug' => 'verified-ride-colombo-galle',
        'title' => 'Colombo to Galle verified route',
        'service_type' => ServiceType::Ride,
        'status' => DealStatus::Published,
        'promotion_id' => $promo->id,
    ]);

    $this->get(route('services.show', ['service' => ServiceType::Ride->value]))
        ->assertOk()
        ->assertSee('id="ride-booking-form"', false)
        ->assertSeeInOrder([
            'Book a Ride',
            'Check Available Vehicles',
            'ride-route-map',
            'Packages for Ride',
            'Active Ride Promotions',
            'Ride Traveler Reviews',
            'Ride booking rules',
            'Other Spinellanka services',
        ]);

    $this->get(route('services.show', ['service' => ServiceType::Rent->value]))
        ->assertOk()
        ->assertSeeInOrder([
            'Rent a Vehicle',
            'Check Available Vehicles',
            'Rent Traveler Reviews',
            'Rent booking rules',
        ]);
});

it('assigns unique editorial imagery across starter package cards without cross-card reuse', function (): void {
    app(StarterContentService::class)->install();

    $response = $this->get(route('home'))->assertOk();
    $html = $response->getContent();
    preg_match_all('/images\/packages\/pkg-[a-z0-9\-]+\.webp/', (string) $html, $matches);
    $uniqueImages = array_values(array_unique($matches[0] ?? []));

    expect(count($uniqueImages))->toBeGreaterThanOrEqual(8)
        ->and(count($matches[0] ?? []))->toBe(count($uniqueImages));
});

it('renders compact footer payment options strip with allowlisting and production omission', function (): void {
    app()->detectEnvironment(fn () => 'staging');
    config(['installer.demo_mode' => true]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Payment options')
        ->assertDontSee('Sample settlement options')
        ->assertDontSee('Approved settlement options')
        ->assertSee('data-payment-toggle', false)
        ->assertSee('images/payments/google_pay.svg', false)
        ->assertSee('images/payments/stripe.svg', false)
        ->assertSeeInOrder([
            'SLTDA/SQA/PRO/TA/01174',
            'PV00302197',
            'Payment options',
            'All rights reserved.',
        ]);

    // In production with no methods configured, the payment options strip is omitted
    app()->detectEnvironment(fn () => 'production');
    config(['installer.demo_mode' => false]);
    app(SiteSettingsService::class)->saveGroup('payments', [
        'payments.enabled_methods' => '',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('id="payment-options"', false)
        ->assertDontSee('Payment options');

    // In production with allowlisted admin methods enabled, only those local marks appear
    app(SiteSettingsService::class)->saveGroup('payments', [
        'payments.enabled_methods' => 'google_pay,bank_transfer',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Payment options')
        ->assertSee('images/payments/google_pay.svg', false)
        ->assertSee('images/payments/bank_transfer.svg', false)
        ->assertDontSee('images/payments/stripe.svg', false)
        ->assertDontSee('images/payments/paytm.svg', false)
        ->assertDontSee('Hosted checkout');
});

it('renders review cards with ratings, avatars, verified/sample guards, and empty state', function (): void {
    app()->detectEnvironment(fn () => 'staging');
    config(['installer.demo_mode' => true]);

    Review::factory()->create([
        'traveler_name' => 'Amaya Perera',
        'traveler_country' => 'United Kingdom',
        'rating' => 5,
        'title' => 'Smooth Colombo departure',
        'review_text' => 'Clean sedan arrived early in Colombo 03.',
        'service_type' => ServiceType::AirportTransfer,
        'source' => ReviewSource::Direct,
        'status' => ReviewStatus::Published,
        'is_featured' => true,
        'verified_trip' => true,
        'is_sample' => false,
    ]);

    Review::factory()->create([
        'traveler_name' => 'Sample Traveler',
        'traveler_country' => 'Germany',
        'rating' => 4,
        'title' => 'Sample coastal ride',
        'review_text' => 'Illustrative demo feedback for client review.',
        'service_type' => ServiceType::Ride,
        'source' => ReviewSource::Google,
        'status' => ReviewStatus::Published,
        'is_featured' => true,
        'verified_trip' => false,
        'is_sample' => true,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Amaya Perera')
        ->assertSee('5 out of 5 stars')
        ->assertSee('Verified trip')
        ->assertSee('Verified Direct Review')
        ->assertSee('Sample Traveler')
        ->assertSee('Sample review');

    app()->detectEnvironment(fn () => 'production');
    config(['installer.demo_mode' => false]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Amaya Perera')
        ->assertDontSee('Sample Traveler')
        ->assertDontSee('Sample review');
});

it('public pages do not inherit unsupported reference claims', function (): void {
    foreach ([route('home'), route('services.show', ['service' => ServiceType::Ride->value])] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('Instant Confirmation')
            ->assertDontSee('Live Flight Tracking')
            ->assertDontSee('4.9/5')
            ->assertDontSee('CARTO')
            ->assertDontSee('basemaps.cartocdn.com');
    }
});

it('renders bounded route map surfaces on criteria and service pages with origin-only referrer policy while keeping home strict no-referrer', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<meta name="referrer" content="no-referrer">', false)
        ->assertDontSee('data-booking-route-map', false);

    foreach (ServiceType::cases() as $service) {
        $this->get(route('services.show', ['service' => $service->value]))
            ->assertOk()
            ->assertSee('<meta name="referrer" content="origin">', false)
            ->assertSee('data-booking-route-map', false);

        $this->get(route($service->bookingRouteName()))
            ->assertOk()
            ->assertSee('<meta name="referrer" content="origin">', false)
            ->assertSee('data-booking-route-map', false)
            ->assertSee('<ol', false);
    }

    $this->get(route('booking.ride'))
        ->assertOk()
        ->assertSee('data-route-preview-btn', false);
});

it('omits the public staging banner and seeds default staging admin, whatsapp, payment options, and fleet/chauffeur images', function (): void {
    app()->call([app(StagingSyntheticFixturesSeeder::class), 'run']);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Staging synthetic demo fixtures active')
        ->assertDontSee('demo-ribbon', false)
        ->assertDontSee('badge-demo', false)
        ->assertSee('data-header-whatsapp', false)
        ->assertSee('images/fleet/fleet-sedan-axio.png', false)
        ->assertSee('images/chauffeurs/chauffeur-01.png', false)
        ->assertSee('Payment options')
        ->assertSee('Charlotte Evans')
        ->assertSee('data-review-card', false);

    $admin = User::query()->where('email', 'admin@gmail.com')->first();
    expect($admin)->not->toBeNull()
        ->and($admin?->hasRole(StaffRole::OwnerAdmin->value))->toBeTrue()
        ->and($admin?->must_change_password)->toBeFalse()
        ->and(Hash::check('admin', (string) $admin?->password))->toBeTrue();
});
