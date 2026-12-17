<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Availability\Services\AirportFleetCounts;
use App\Domain\Booking\ServiceType;
use App\Domain\Offers\Services\DealCatalogService;
use App\Domain\Offers\Services\ReviewService;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Domain\Pricing\Services\ExchangeRateService;
use App\Models\RentPolicy;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class PublicServiceController extends Controller
{
    public function __invoke(
        string $service,
        DealCatalogService $dealCatalog,
        ReviewService $reviewService,
        ExchangeRateService $exchangeRateService,
        ProviderReadinessService $readinessService,
    ): Response {
        $serviceType = ServiceType::tryFrom($service);

        abort_if($serviceType === null, 404);

        $serviceDeals = Schema::hasTable('deals')
            ? $dealCatalog->getPublishedDeals(serviceType: $serviceType, limit: 6)
            : collect();

        $servicePromotions = Schema::hasTable('promotions')
            ? $dealCatalog->getActivePromotions($serviceType, 2)
            : collect();

        $serviceReviews = Schema::hasTable('reviews')
            ? $reviewService->getPublishedReviews($serviceType, 4)
            : collect();

        $fxBasis = Schema::hasTable('exchange_rate_bases')
            ? $exchangeRateService->getLatestRate()
            : null;

        $rentPolicy = $serviceType === ServiceType::Rent && Schema::hasTable('rent_policies')
            ? RentPolicy::current()
            : null;

        $isStagingSynthetic = ! app()->isProduction() && $readinessService->hasSyntheticStagingState();

        return response()->view('services.show', [
            'airportCounts' => app(AirportFleetCounts::class)->today(),
            'service' => $serviceType,
            'services' => ServiceType::displayOrder(),
            'serviceDeals' => $serviceDeals,
            'servicePromotions' => $servicePromotions,
            'serviceReviews' => $serviceReviews,
            'fxBasis' => $fxBasis,
            'rentPolicy' => $rentPolicy,
            'isStagingSynthetic' => $isStagingSynthetic,
        ]);
    }
}
