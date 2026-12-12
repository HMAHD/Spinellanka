<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\DriverStatus;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Domain\Media\Services\BrandMediaService;
use App\Domain\Offers\Services\DealCatalogService;
use App\Domain\Offers\Services\ReviewService;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Domain\Pricing\Services\ExchangeRateService;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class PublicHomeController extends Controller
{
    public function __invoke(
        DealCatalogService $dealCatalog,
        ReviewService $reviewService,
        ExchangeRateService $exchangeRateService,
        ProviderReadinessService $readinessService,
    ): Response {
        $hasDeals = Schema::hasTable('deals');
        $hasPromotions = Schema::hasTable('promotions');
        $hasReviews = Schema::hasTable('reviews');
        $hasVehicles = Schema::hasTable('vehicles');
        $hasDrivers = Schema::hasTable('drivers');
        $hasExchangeRates = Schema::hasTable('exchange_rate_bases');

        $isStagingSynthetic = ! app()->isProduction() && $readinessService->hasSyntheticStagingState();

        $featuredDeals = $hasDeals ? $dealCatalog->getFeaturedDeals(8) : collect();
        $catalogDeals = $hasDeals ? $dealCatalog->getPublishedDeals(limit: 8) : collect();
        $dealsByService = $hasDeals ? $dealCatalog->getPublishedDealsByService(3) : [];
        $featuredPromotions = $hasPromotions ? $dealCatalog->getActivePromotions(limit: 4) : collect();
        $featuredReviews = $hasReviews ? $reviewService->getFeaturedReviews(4) : collect();

        $verifiedVehicles = $hasVehicles
            ? Vehicle::query()
                ->where('status', VehicleStatus::Active)
                ->excludeSyntheticInProduction()
                ->with('publicApprovedMedia')
                ->orderBy('id')
                ->limit(5)
                ->get()
            : collect();

        $verifiedDrivers = $hasDrivers
            ? Driver::query()
                ->where('status', DriverStatus::Active)
                ->excludeSyntheticInProduction()
                ->whereHas('assignments', function ($q): void {
                    $q->where('is_permanent', true)->whereNull('ends_at');
                })
                ->orderBy('id')
                ->limit(4)
                ->get()
            : collect();

        $fxBasis = $hasExchangeRates ? $exchangeRateService->getLatestRate() : null;

        return response()->view('home', [
            'services' => ServiceType::displayOrder(),
            'featuredDeals' => $featuredDeals,
            'catalogDeals' => $catalogDeals,
            'dealsByService' => $dealsByService,
            'featuredPromotions' => $featuredPromotions,
            'featuredReviews' => $featuredReviews,
            'verifiedVehicles' => $verifiedVehicles,
            'verifiedDrivers' => $verifiedDrivers,
            'fxBasis' => $fxBasis,
            'isStagingSynthetic' => $isStagingSynthetic,
            'destinations' => self::curatedDestinations(),
        ]);
    }

    /**
     * Approved openly-licensed destination photography tiles linking into Ride prefill.
     *
     * @return array<int, array{slug: string, name: string, region: string, image: ?string, alt: string, webp_srcset: ?string, avif_srcset: ?string, exists: bool}>
     */
    protected static function curatedDestinations(): array
    {
        $media = app(BrandMediaService::class);
        $defs = [
            ['slug' => 'colombo', 'name' => 'Colombo', 'region' => 'Commercial capital & western coast'],
            ['slug' => 'negombo', 'name' => 'Negombo', 'region' => 'Lagoon & airport coastal hub'],
            ['slug' => 'galle', 'name' => 'Galle Fort', 'region' => 'Southern heritage ramparts & coast'],
            ['slug' => 'mirissa-weligama', 'name' => 'Mirissa & Weligama', 'region' => 'Southern bays & headlands'],
            ['slug' => 'kandy', 'name' => 'Kandy', 'region' => 'Hill-country lake & temple city'],
            ['slug' => 'ella', 'name' => 'Ella Hill Country', 'region' => 'Highland tea ridges & valley views'],
        ];

        return array_map(static function (array $item) use ($media): array {
            $resolved = $media->resolve('destination.'.$item['slug']);

            return [
                'slug' => $item['slug'],
                'name' => $item['name'],
                'region' => $item['region'],
                'image' => $resolved['url'],
                'alt' => $resolved['alt'],
                'webp_srcset' => $resolved['webp_srcset'],
                'avif_srcset' => $resolved['avif_srcset'],
                'exists' => $resolved['exists'],
            ];
        }, $defs);
    }
}
