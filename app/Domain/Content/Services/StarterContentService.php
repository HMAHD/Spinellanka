<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Audit\Services\AuditService;
use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\ServiceType;
use App\Models\Deal;
use App\Models\Promotion;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StarterContentService
{
    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Install production-safe generic starter packages and editorial sample promotions.
     * Never creates fake bookings, travelers, payments, reviews, vehicles, drivers,
     * pricing rules, or availability blocks, and never overwrites Owner-verified records.
     *
     * @return array{deals_created: int, deals_updated: int, promotions_created: int, promotions_updated: int}
     */
    public function install(?User $actor = null): array
    {
        return DB::transaction(function () use ($actor): array {
            $now = Carbon::now('Asia/Colombo');
            $promosCreated = 0;
            $promosUpdated = 0;
            $dealsCreated = 0;
            $dealsUpdated = 0;

            $promoMap = [];
            foreach ($this->promotionDefinitions($now) as $def) {
                $existing = Promotion::query()->where('code', $def['code'])->first();

                if ($existing === null) {
                    $promoMap[$def['code']] = Promotion::query()->create(array_merge($def, [
                        'is_sample' => true,
                        'verified_at' => null,
                        'created_by_user_id' => $actor?->id,
                    ]));
                    $promosCreated++;
                } elseif ($existing->isSampleUnverified()) {
                    $existing->update(array_merge($def, [
                        'updated_by_user_id' => $actor?->id,
                    ]));
                    $promoMap[$def['code']] = $existing;
                    $promosUpdated++;
                } else {
                    $promoMap[$def['code']] = $existing;
                }
            }

            foreach ($this->dealDefinitions($now) as $def) {
                $promoCode = $def['promo_code'] ?? null;
                unset($def['promo_code']);
                $def['promotion_id'] = $promoCode && isset($promoMap[$promoCode]) ? $promoMap[$promoCode]->id : null;

                $existing = Deal::query()->where('slug', $def['slug'])->first();

                if ($existing === null) {
                    Deal::query()->create(array_merge($def, [
                        'is_sample' => true,
                        'verified_at' => null,
                        'created_by_user_id' => $actor?->id,
                    ]));
                    $dealsCreated++;
                } elseif ($existing->isSampleUnverified()) {
                    $existing->update(array_merge($def, [
                        'updated_by_user_id' => $actor?->id,
                    ]));
                    $dealsUpdated++;
                }
            }

            $this->auditService->record(
                action: 'content.starter_installed',
                actor: $actor,
                summary: "Installed/refreshed production-safe starter content ({$dealsCreated} new deals, {$promosCreated} new promotions, marked Sample)",
                metadata: [
                    'deals_created' => $dealsCreated,
                    'deals_updated' => $dealsUpdated,
                    'promotions_created' => $promosCreated,
                    'promotions_updated' => $promosUpdated,
                ],
                actorType: $actor instanceof User ? 'staff' : 'system'
            );

            return [
                'deals_created' => $dealsCreated,
                'deals_updated' => $dealsUpdated,
                'promotions_created' => $promosCreated,
                'promotions_updated' => $promosUpdated,
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function promotionDefinitions(Carbon $now): array
    {
        return [
            [
                'code' => 'STARTER-AIRPORT-INTRO',
                'name' => 'Sample Airport Welcome Rate',
                'explanation' => 'Sample seasonal promotion card for review. Verify and customize live commercial terms before publishing real rates.',
                'scope' => PromotionScope::Service->value,
                'service_type' => ServiceType::AirportPickup->value,
                'discount_type' => PromotionDiscountType::FixedAmount->value,
                'discount_value' => 1000,
                'currency' => 'USD',
                'status' => PromotionStatus::Active->value,
                'priority' => 10,
                'starts_at' => $now->copy()->subDay(),
                'ends_at' => $now->copy()->addMonths(6),
            ],
            [
                'code' => 'STARTER-CHAUFFEUR-INTRO',
                'name' => 'Sample Multi-Day Ride Offer',
                'explanation' => 'Sample chauffeured charter card for layout review. Owner verification required before applying to confirmed quotes.',
                'scope' => PromotionScope::Service->value,
                'service_type' => ServiceType::Ride->value,
                'discount_type' => PromotionDiscountType::PercentageBasisPoints->value,
                'discount_value' => 1000,
                'currency' => 'USD',
                'status' => PromotionStatus::Active->value,
                'priority' => 10,
                'starts_at' => $now->copy()->subDay(),
                'ends_at' => $now->copy()->addMonths(6),
            ],
        ];
    }

    /**
     * Generic starter route packages across all 4 service lines with zero fabricated prices,
     * fleet units, driver promises, or customer claims.
     *
     * @return list<array<string, mixed>>
     */
    protected function dealDefinitions(Carbon $now): array
    {
        return [
            [
                'slug' => 'starter-airport-pickup-cmb-colombo',
                'service_type' => ServiceType::AirportPickup->value,
                'title' => 'Bandaranaike Airport (CMB) to Colombo Arrival',
                'summary' => 'Sample preconfigured arrival pickup route from Bandaranaike International Airport to central Colombo hotels.',
                'description_markdown' => "## Route Overview\n\nAdvance-booked chauffeured arrival pickup aligned to your flight schedule in Asia/Colombo time.\n\n- Live fleet suitability & availability checked upfront\n- Every request remains pending until staff confirmation\n- Replace or verify this sample package copy in Offers & Promotions",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'destination_text' => 'Colombo',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.cmb_colombo_arrival',
                ],
                'image_path' => null,
                'image_alt' => 'Airport arrival pickup service in Sri Lanka',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 90,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => 'STARTER-AIRPORT-INTRO',
            ],
            [
                'slug' => 'starter-airport-transfer-colombo-cmb',
                'service_type' => ServiceType::AirportTransfer->value,
                'title' => 'Colombo & Negombo to CMB Departure Transfer',
                'summary' => 'Sample departure airport transfer with advance buffer planning before check-in.',
                'description_markdown' => "## Route Overview\n\nScheduled hotel-to-airport departure transfer engineered around international check-in timing.\n\n- Advance booking with staff confirmation\n- Exact available vehicle chosen on search",
                'preset_payload' => [
                    'origin_text' => 'Colombo',
                    'airport' => 'CMB',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.colombo_cmb_departure',
                ],
                'image_path' => null,
                'image_alt' => 'Airport departure transfer across Sri Lanka',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 85,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
            [
                'slug' => 'starter-ride-galle-coast-charter',
                'service_type' => ServiceType::Ride->value,
                'title' => 'Colombo to Galle Fort Chauffeured Charter',
                'summary' => 'Sample point-to-point or multi-stop Southern Expressway chauffeured Ride template.',
                'description_markdown' => "## Route Overview\n\nChauffeured Sri Lanka route with support for ordered intermediate stops and optional return leg scheduling.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'origin_text' => 'Colombo',
                    'destination_text' => 'Galle Fort',
                    'passenger_count' => 3,
                    'luggage_count' => 3,
                    'media_slot' => 'package.galle_coast_charter',
                ],
                'image_path' => null,
                'image_alt' => 'Chauffeured route from Colombo to Galle Fort',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 80,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => 'STARTER-CHAUFFEUR-INTRO',
            ],
            [
                'slug' => 'starter-ride-kandy-ella-highlands',
                'service_type' => ServiceType::Ride->value,
                'title' => 'Kandy to Ella Hill Country Scenic Ride',
                'summary' => 'Sample highland chauffeured route across tea country stops with waiting intervals.',
                'description_markdown' => "## Route Overview\n\nAdvance-reserved chauffeured hill-country journey with transparent multi-stop itinerary entry.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'origin_text' => 'Kandy',
                    'destination_text' => 'Ella Hill Country',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.kandy_ella_highlands',
                ],
                'image_path' => null,
                'image_alt' => 'Hill country chauffeured ride near Ella, Sri Lanka',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 75,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
            [
                'slug' => 'starter-rent-colombo-self-drive',
                'service_type' => ServiceType::Rent->value,
                'title' => 'Colombo Multi-Day Self-Drive Vehicle Hire',
                'summary' => 'Sample 24-hour self-drive vehicle hire template without a chauffeur (original licence/IDP checked at handover).',
                'description_markdown' => "## Service Overview\n\nSelf-drive Rent uses full 24-hour periods in Sri Lanka time (Asia/Colombo) with refundable security deposit disclosure and original-document verification at handover.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'duration_days' => 3,
                    'passenger_count' => 4,
                    'luggage_count' => 2,
                    'media_slot' => 'package.colombo_self_drive',
                ],
                'image_path' => null,
                'image_alt' => 'Self-drive rental service in Colombo, Sri Lanka',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 70,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
            [
                'slug' => 'starter-pickup-mirissa-southern-transfer',
                'service_type' => ServiceType::AirportPickup->value,
                'title' => 'CMB Airport to Mirissa & Weligama Coast',
                'summary' => 'Sample long-distance coastal arrival pickup directly from CMB terminal to southern surf bays.',
                'description_markdown' => "## Route Overview\n\nScheduled arrival transfer from CMB Airport toward Weligama and Mirissa.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'destination_text' => 'Mirissa & Weligama',
                    'passenger_count' => 2,
                    'luggage_count' => 3,
                    'media_slot' => 'package.mirissa_southern_pickup',
                ],
                'image_path' => null,
                'image_alt' => 'Airport pickup to Mirissa southern coast',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 65,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
            [
                'slug' => 'starter-transfer-sigiriya-to-cmb',
                'service_type' => ServiceType::AirportTransfer->value,
                'title' => 'Sigiriya & Cultural Triangle to CMB Departure',
                'summary' => 'Sample early-morning departure transfer template from the Cultural Triangle to Bandaranaike Airport.',
                'description_markdown' => "## Route Overview\n\nGuided departure pickup calculation accounting for Cultural Triangle drive duration before check-in.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'origin_text' => 'Sigiriya',
                    'airport' => 'CMB',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.sigiriya_cultural_transfer',
                ],
                'image_path' => null,
                'image_alt' => 'Airport departure transfer from Sigiriya region',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 60,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
            [
                'slug' => 'starter-rent-negombo-coast-week',
                'service_type' => ServiceType::Rent->value,
                'title' => 'Negombo Coastal Hub 5-Day Self-Drive',
                'summary' => 'Sample five-period self-drive starting near Negombo & CMB corridor; driver eligibility checked at handover.',
                'description_markdown' => "## Service Overview\n\nFlexible self-drive touring without a chauffeur, using exact vehicle selection and 24-hour hire cycles.\n\n- Sample starter template ready for Owner review",
                'preset_payload' => [
                    'duration_days' => 5,
                    'passenger_count' => 4,
                    'luggage_count' => 2,
                    'media_slot' => 'package.negombo_coast_rent',
                ],
                'image_path' => null,
                'image_alt' => 'Self-drive hire starting in Negombo, Sri Lanka',
                'status' => DealStatus::Published->value,
                'is_featured' => true,
                'priority' => 55,
                'published_at' => $now->copy()->subDay(),
                'promo_code' => null,
            ],
        ];
    }
}
