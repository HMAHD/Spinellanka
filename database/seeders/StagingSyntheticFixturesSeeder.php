<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Booking\Enums\DealStatus;
use App\Domain\Booking\Enums\PromotionDiscountType;
use App\Domain\Booking\Enums\PromotionScope;
use App\Domain\Booking\Enums\PromotionStatus;
use App\Domain\Booking\Enums\ReviewSource;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\ServiceType;
use App\Domain\Catalog\Enums\DriverStatus;
use App\Domain\Catalog\Enums\ExtraPricingType;
use App\Domain\Catalog\Enums\MediaType;
use App\Domain\Catalog\Enums\TransmissionType;
use App\Domain\Catalog\Enums\VehicleStatus;
use App\Domain\Catalog\Enums\VehicleType;
use App\Domain\Catalog\Services\DriverAssignmentService;
use App\Domain\Catalog\Services\DriverService;
use App\Domain\Catalog\Services\ExtraService;
use App\Domain\Catalog\Services\VehicleService;
use App\Domain\Identity\Role as StaffRole;
use App\Domain\Pricing\Enums\PricingComponentType;
use App\Domain\Pricing\Enums\PricingUnit;
use App\Domain\Pricing\Services\ExchangeRateService;
use App\Domain\Pricing\Services\PricingRuleService;
use App\Domain\Pricing\Services\RentPolicyService;
use App\Domain\Settings\Services\SiteSettingsService;
use App\Models\Deal;
use App\Models\Driver;
use App\Models\Extra;
use App\Models\PricingRule;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleMedia;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * CHG-003: Staging-only synthetic fixtures for Phase 16 reconciliation and journey verification.
 * Strictly prohibited in production environments and blocked from production_approved exports.
 */
class StagingSyntheticFixturesSeeder extends Seeder
{
    public function run(
        VehicleService $vehicleService,
        DriverService $driverService,
        DriverAssignmentService $driverAssignmentService,
        ExtraService $extraService,
        PricingRuleService $pricingRuleService,
        ExchangeRateService $exchangeRateService,
        RentPolicyService $rentPolicyService,
    ): void {
        if (app()->isProduction()) {
            throw new RuntimeException('StagingSyntheticFixturesSeeder cannot execute in production environment.');
        }

        // 1. Ensure active RentPolicy matches approved Checklist §8 defaults
        $rentPolicyService->updateActivePolicy([
            'min_driver_age' => 23,
            'max_driver_age' => 70,
            'min_licence_years' => 2,
            'idp_required' => true,
            'max_additional_drivers' => 1,
            'security_deposit_minor_units' => 50000,
            'insurance_excess_minor_units' => 50000,
            'daily_mileage_km' => 100,
            'excess_mileage_rate_minor_units' => 30,
            'grace_period_minutes' => 59,
            'extra_hours_threshold' => 5,
            'full_day_threshold_hours' => 6,
            'office_handover_available' => true,
            'airport_handover_available' => true,
            'hotel_delivery_available' => true,
            'hotel_delivery_fee_minor_units' => 2000,
            'prohibited_roads_text' => 'Paved public roads only; off-road driving strictly prohibited.',
            'smoking_penalty_minor_units' => 15000,
        ]);

        // 2. Ensure synthetic USD/LKR approximation basis
        $latestRate = $exchangeRateService->getLatestRate();
        if ($latestRate === null || (string) $latestRate->rate !== '308.5000') {
            $exchangeRateService->recordRate(
                '308.5000',
                'SYNTHETIC STAGING BASIS — CBSL Indicative Reference (CHG-003)',
                Carbon::parse('2026-11-27 00:00:00', 'Asia/Colombo'),
            );
        }

        // 3. Exactly 5 synthetic fleet vehicles (CHG-003)
        $vehicleDefinitions = [
            [
                'internal_fleet_id' => 'SYNTH-VEH-01',
                'public_name' => 'SYNTHETIC Sedan 01 (Staging Fixture)',
                'make' => 'Toyota',
                'model' => 'Axio Hybrid (Synthetic)',
                'year' => 2022,
                'license_plate' => 'SYNTH-0001',
                'vehicle_type' => VehicleType::Sedan->value,
                'passenger_capacity' => 3,
                'luggage_capacity' => 3,
                'transmission' => TransmissionType::Automatic->value,
                'has_ac' => true,
                'accessibility_features' => ['Low step-in height'],
                'amenities' => ['Air conditioning', 'USB charging'],
                'eligible_for_pickup' => true,
                'eligible_for_transfer' => true,
                'eligible_for_ride' => true,
                'eligible_for_rent' => false,
                'turnaround_buffer_minutes' => 90,
                'status' => VehicleStatus::Active->value,
            ],
            [
                'internal_fleet_id' => 'SYNTH-VEH-02',
                'public_name' => 'SYNTHETIC Touring Van 02 (Staging Fixture)',
                'make' => 'Toyota',
                'model' => 'KDH High Roof (Synthetic)',
                'year' => 2023,
                'license_plate' => 'SYNTH-0002',
                'vehicle_type' => VehicleType::LuxuryVan->value,
                'passenger_capacity' => 7,
                'luggage_capacity' => 7,
                'transmission' => TransmissionType::Automatic->value,
                'has_ac' => true,
                'accessibility_features' => ['Wide sliding door'],
                'amenities' => ['Dual-zone A/C', 'Reclining seats'],
                'eligible_for_pickup' => true,
                'eligible_for_transfer' => true,
                'eligible_for_ride' => true,
                'eligible_for_rent' => false,
                'turnaround_buffer_minutes' => 120,
                'status' => VehicleStatus::Active->value,
            ],
            [
                'internal_fleet_id' => 'SYNTH-VEH-03',
                'public_name' => 'SYNTHETIC SUV 03 (Staging Fixture)',
                'make' => 'Mitsubishi',
                'model' => 'Outlander (Synthetic)',
                'year' => 2023,
                'license_plate' => 'SYNTH-0003',
                'vehicle_type' => VehicleType::Suv->value,
                'passenger_capacity' => 4,
                'luggage_capacity' => 4,
                'transmission' => TransmissionType::Automatic->value,
                'has_ac' => true,
                'accessibility_features' => [],
                'amenities' => ['Air conditioning', 'Luggage cover'],
                'eligible_for_pickup' => true,
                'eligible_for_transfer' => true,
                'eligible_for_ride' => true,
                'eligible_for_rent' => true,
                'turnaround_buffer_minutes' => 120,
                'status' => VehicleStatus::Active->value,
            ],
            [
                'internal_fleet_id' => 'SYNTH-VEH-04',
                'public_name' => 'SYNTHETIC Minivan 04 (Staging Fixture)',
                'make' => 'Suzuki',
                'model' => 'Every Wagon (Synthetic)',
                'year' => 2021,
                'license_plate' => 'SYNTH-0004',
                'vehicle_type' => VehicleType::Minivan->value,
                'passenger_capacity' => 5,
                'luggage_capacity' => 4,
                'transmission' => TransmissionType::Automatic->value,
                'has_ac' => true,
                'accessibility_features' => [],
                'amenities' => ['Air conditioning'],
                'eligible_for_pickup' => true,
                'eligible_for_transfer' => false,
                'eligible_for_ride' => true,
                'eligible_for_rent' => false,
                'turnaround_buffer_minutes' => 90,
                'status' => VehicleStatus::Active->value,
            ],
            [
                'internal_fleet_id' => 'SYNTH-VEH-05',
                'public_name' => 'SYNTHETIC Self-Drive Compact 05 (Staging Fixture)',
                'make' => 'Suzuki',
                'model' => 'Swift (Synthetic)',
                'year' => 2022,
                'license_plate' => 'SYNTH-0005',
                'vehicle_type' => VehicleType::Compact->value,
                'passenger_capacity' => 4,
                'luggage_capacity' => 2,
                'transmission' => TransmissionType::Automatic->value,
                'has_ac' => true,
                'accessibility_features' => [],
                'amenities' => ['Air conditioning', 'Bluetooth audio'],
                'eligible_for_pickup' => false,
                'eligible_for_transfer' => false,
                'eligible_for_ride' => false,
                'eligible_for_rent' => true,
                'turnaround_buffer_minutes' => 120,
                'status' => VehicleStatus::Active->value,
            ],
        ];

        $vehicleMediaMap = [
            'SYNTH-VEH-01' => ['file_path' => 'images/fleet/fleet-sedan-axio.png', 'alt_text' => 'Silver Toyota Axio Hybrid executive sedan along coastal Sri Lanka avenue'],
            'SYNTH-VEH-02' => ['file_path' => 'images/fleet/fleet-van-kdh.png', 'alt_text' => 'Pearl-white Toyota HiAce KDH touring van outside tropical resort pavilion'],
            'SYNTH-VEH-03' => ['file_path' => 'images/fleet/fleet-suv-outlander.png', 'alt_text' => 'Dark blue Mitsubishi Outlander SUV overlooking Sri Lankan tea hills'],
            'SYNTH-VEH-04' => ['file_path' => 'images/fleet/fleet-minivan-every.png', 'alt_text' => 'White Suzuki Every Wagon minivan near southern Sri Lanka coastal promenade'],
            'SYNTH-VEH-05' => ['file_path' => 'images/fleet/fleet-compact-swift.png', 'alt_text' => 'Metallic red Suzuki Swift compact hatchback in Colombo courtyard driveway'],
        ];

        $vehicles = [];
        foreach ($vehicleDefinitions as $def) {
            $existing = Vehicle::where('internal_fleet_id', $def['internal_fleet_id'])->first();
            $vehicle = $existing === null
                ? $vehicleService->createVehicle($def)
                : $vehicleService->updateVehicle($existing, $def);
            $vehicles[$def['internal_fleet_id']] = $vehicle;

            $mediaDef = $vehicleMediaMap[$def['internal_fleet_id']];
            VehicleMedia::query()->firstOrCreate(
                [
                    'vehicle_id' => $vehicle->id,
                    'file_path' => $mediaDef['file_path'],
                ],
                [
                    'disk' => 'public',
                    'media_type' => MediaType::ExteriorFront,
                    'alt_text' => $mediaDef['alt_text'],
                    'photographer' => 'Spinellanka Editorial Staging Art',
                    'usage_rights' => 'Staging approved',
                    'sort_order' => 1,
                    'is_approved' => true,
                ],
            );
        }

        // 4. Synthetic public-safe permanent drivers for chauffeured vehicles (zero real PII)
        $driverMap = [
            'SYNTH-VEH-01' => ['public_name' => 'Synthetic Chauffeur 01', 'full_name' => 'SYNTH-DRIVER-01', 'phone' => '+94000000001', 'portrait_path' => 'images/chauffeurs/chauffeur-01.png'],
            'SYNTH-VEH-02' => ['public_name' => 'Synthetic Chauffeur 02', 'full_name' => 'SYNTH-DRIVER-02', 'phone' => '+94000000002', 'portrait_path' => 'images/chauffeurs/chauffeur-02.png'],
            'SYNTH-VEH-03' => ['public_name' => 'Synthetic Chauffeur 03', 'full_name' => 'SYNTH-DRIVER-03', 'phone' => '+94000000003', 'portrait_path' => 'images/chauffeurs/chauffeur-03.png'],
            'SYNTH-VEH-04' => ['public_name' => 'Synthetic Chauffeur 04', 'full_name' => 'SYNTH-DRIVER-04', 'phone' => '+94000000004', 'portrait_path' => 'images/chauffeurs/chauffeur-04.png'],
        ];

        foreach ($driverMap as $fleetId => $dData) {
            $vehicle = $vehicles[$fleetId];
            $driver = Driver::where('full_name', $dData['full_name'])->first();
            if ($driver === null) {
                $driver = $driverService->createDriver([
                    'public_name' => $dData['public_name'],
                    'full_name' => $dData['full_name'],
                    'phone' => $dData['phone'],
                    'portrait_path' => $dData['portrait_path'],
                    'status' => DriverStatus::Active->value,
                    'public_trust_facts' => ['Staging synthetic driver fixture'],
                ]);
            } elseif (blank($driver->portrait_path)) {
                $driver->update(['portrait_path' => $dData['portrait_path']]);
            }

            if (! $vehicle->driverAssignments()->where('is_permanent', true)->whereNull('ends_at')->exists()) {
                $driverAssignmentService->assignPermanentDriver(
                    $vehicle,
                    $driver,
                    Carbon::parse('2026-11-27 00:00:00', 'Asia/Colombo'),
                    'SYNTHETIC STAGING PERMANENT TIE',
                );
            }
        }

        // 5. Synthetic Extras
        $extras = [
            [
                'name' => 'Child Safety Seat (Synthetic)',
                'slug' => 'synth-child-seat',
                'description' => 'Synthetic staging fixture child seat.',
                'price_minor_units' => 1000,
                'currency' => 'USD',
                'pricing_type' => ExtraPricingType::PerBooking->value,
                'max_quantity' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Booster Seat (Synthetic)',
                'slug' => 'synth-booster-seat',
                'description' => 'Synthetic staging fixture booster seat.',
                'price_minor_units' => 800,
                'currency' => 'USD',
                'pricing_type' => ExtraPricingType::PerBooking->value,
                'max_quantity' => 2,
                'is_active' => true,
            ],
        ];
        foreach ($extras as $eDef) {
            $existingExtra = Extra::where('slug', $eDef['slug'])->first();
            $extra = $existingExtra === null
                ? $extraService->createExtra($eDef)
                : $extraService->updateExtra($existingExtra, $eDef);

            if (! $extra->compatibilities()->exists()) {
                $extraService->createCompatibilityRule($extra, [
                    'service_type' => null,
                    'vehicle_type' => null,
                    'vehicle_id' => null,
                    'is_compatible' => true,
                ]);
            }
        }

        // 6. Synthetic Pricing Rules for all 4 services (deterministic config_key)
        $effectiveFrom = Carbon::parse('2026-11-01 00:00:00', 'Asia/Colombo');
        $rules = [
            [
                'config_key' => 'synth_pickup_default_v1',
                'service_type' => ServiceType::AirportPickup,
                'priority' => 10,
                'notes' => 'SYNTHETIC STAGING RULE — Airport Pickup Default',
                'components' => [
                    ['component_type' => PricingComponentType::Base->value, 'unit' => PricingUnit::Flat->value, 'amount_minor_units' => 2500, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Distance->value, 'unit' => PricingUnit::PerKm->value, 'amount_minor_units' => 80, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::AirportFee->value, 'unit' => PricingUnit::Flat->value, 'amount_minor_units' => 500, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                ],
            ],
            [
                'config_key' => 'synth_transfer_default_v1',
                'service_type' => ServiceType::AirportTransfer,
                'priority' => 10,
                'notes' => 'SYNTHETIC STAGING RULE — Airport Transfer Default',
                'components' => [
                    ['component_type' => PricingComponentType::Base->value, 'unit' => PricingUnit::Flat->value, 'amount_minor_units' => 2200, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Distance->value, 'unit' => PricingUnit::PerKm->value, 'amount_minor_units' => 80, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                ],
            ],
            [
                'config_key' => 'synth_ride_default_v1',
                'service_type' => ServiceType::Ride,
                'priority' => 10,
                'notes' => 'SYNTHETIC STAGING RULE — Chauffeured Ride Default',
                'components' => [
                    ['component_type' => PricingComponentType::Base->value, 'unit' => PricingUnit::Flat->value, 'amount_minor_units' => 3000, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Distance->value, 'unit' => PricingUnit::PerKm->value, 'amount_minor_units' => 90, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Stop->value, 'unit' => PricingUnit::PerStop->value, 'amount_minor_units' => 500, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Waiting->value, 'unit' => PricingUnit::PerHour->value, 'amount_minor_units' => 600, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                ],
            ],
            [
                'config_key' => 'synth_rent_default_v1',
                'service_type' => ServiceType::Rent,
                'priority' => 10,
                'notes' => 'SYNTHETIC STAGING RULE — Self-Drive Rent Default',
                'components' => [
                    ['component_type' => PricingComponentType::Duration->value, 'unit' => PricingUnit::PerDay->value, 'amount_minor_units' => 5500, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => false],
                    ['component_type' => PricingComponentType::Deposit->value, 'unit' => PricingUnit::Flat->value, 'amount_minor_units' => 50000, 'currency' => 'USD', 'is_taxable' => false, 'is_deposit' => true],
                ],
            ],
        ];

        $existingActiveRules = PricingRule::where('is_active', true)->get();
        foreach ($rules as $ruleDef) {
            $alreadyExists = $existingActiveRules->first(
                fn (PricingRule $r): bool => ($r->metadata['config_key'] ?? null) === $ruleDef['config_key']
            );
            if ($alreadyExists === null) {
                $pricingRuleService->createRule([
                    'service_type' => $ruleDef['service_type'],
                    'vehicle_id' => null,
                    'priority' => $ruleDef['priority'],
                    'is_active' => true,
                    'effective_from' => $effectiveFrom,
                    'notes' => $ruleDef['notes'],
                    'metadata' => ['config_key' => $ruleDef['config_key'], 'synthetic_staging' => true],
                    'components' => $ruleDef['components'],
                ]);
            }
        }

        // 7. Synthetic Staging Deals across all 4 services (2 per service) + 1 Deal-scoped Promotion (CHG-003)
        $dealEffective = Carbon::parse('2026-11-01 00:00:00', 'Asia/Colombo');
        $dealDefinitions = [
            [
                'slug' => 'synth-cmb-colombo-express-pickup',
                'service_type' => ServiceType::AirportPickup,
                'title' => 'CMB Airport to Colombo Fort Direct Arrival (Synthetic)',
                'summary' => 'Flight-monitored meet-and-greet arrival transfer from Bandaranaike International Airport (CMB) directly to central Colombo hotels.',
                'description_markdown' => "### Included Arrival Workflow\n- Flight-number monitoring at Bandaranaike International Airport (CMB)\n- Direct expressway transfer to central Colombo hotels\n- Live exact vehicle selection on the next step",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'flight_number' => 'UL504',
                    'destination_text' => 'Colombo Fort Hotel District',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.cmb_colombo_arrival',
                ],
                'image_path' => '/images/packages/pkg-cmb-colombo-arrival.webp',
                'image_alt' => 'Executive arrival sedan waiting outside coastal Sri Lanka avenue (Staging Synthetic)',
                'is_featured' => true,
                'priority' => 80,
            ],
            [
                'slug' => 'synth-cmb-galle-express-pickup',
                'service_type' => ServiceType::AirportPickup,
                'title' => 'CMB Airport to Galle Fort & Unawatuna Arrival (Synthetic)',
                'summary' => 'Seamless Southern Expressway arrival pickup directly from CMB arrivals to coastal resorts in Galle and Unawatuna.',
                'description_markdown' => "### Included Arrival Workflow\n- Complimentary terminal meet-and-greet with welcome board\n- Express highway routing from Katunayake to Southern Coast hotels\n- Verified passenger & luggage fit checked before vehicle hold",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'flight_number' => 'EK650',
                    'destination_text' => 'Galle Fort & Unawatuna Coast',
                    'passenger_count' => 3,
                    'luggage_count' => 3,
                    'media_slot' => 'package.mirissa_southern_pickup',
                ],
                'image_path' => '/images/packages/pkg-mirissa-southern-pickup.webp',
                'image_alt' => 'Arrival touring MPV overlooking southern Sri Lanka coastal horizon (Staging Synthetic)',
                'is_featured' => false,
                'priority' => 70,
            ],
            [
                'slug' => 'synth-galle-cmb-airport-transfer',
                'service_type' => ServiceType::AirportTransfer,
                'title' => 'Galle Fort to CMB Departure Transfer (Synthetic)',
                'summary' => 'Timed Southern Expressway departure transfer from Galle Fort to Bandaranaike International Airport with recommended pickup buffer.',
                'description_markdown' => "### Included Departure Workflow\n- Calculated highway buffer ahead of check-in cutoff\n- Southern Expressway direct airport routing\n- Pending staff confirmation with exact chauffeur details",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'flight_number' => 'UL505',
                    'origin_text' => 'Galle Fort Lighthouse',
                    'passenger_count' => 2,
                    'luggage_count' => 2,
                    'media_slot' => 'package.colombo_cmb_departure',
                ],
                'image_path' => '/images/packages/pkg-colombo-cmb-departure.webp',
                'image_alt' => 'Chauffeured departure SUV prepared outside timber pavilion at dawn (Staging Synthetic)',
                'is_featured' => true,
                'priority' => 60,
            ],
            [
                'slug' => 'synth-kandy-cmb-airport-transfer',
                'service_type' => ServiceType::AirportTransfer,
                'title' => 'Kandy to CMB Departure Transfer (Synthetic)',
                'summary' => 'Hill-country to international airport departure transfer timed automatically around Sri Lanka highway buffer guidance.',
                'description_markdown' => "### Included Departure Workflow\n- Direct pickup from central Kandy hotels or residences\n- Automatic 180-minute check-in & mountain road contingency calculation\n- Exact vehicle selection with verified boot capacity",
                'preset_payload' => [
                    'airport' => 'CMB',
                    'flight_number' => 'QR665',
                    'origin_text' => 'Kandy Lake City Center',
                    'passenger_count' => 3,
                    'luggage_count' => 3,
                    'media_slot' => 'package.sigiriya_cultural_transfer',
                ],
                'image_path' => '/images/packages/pkg-sigiriya-cultural-transfer.webp',
                'image_alt' => 'Passenger departure sedan traveling down morning tree-lined road (Staging Synthetic)',
                'is_featured' => false,
                'priority' => 50,
            ],
            [
                'slug' => 'synth-colombo-galle-chauffeured-ride',
                'service_type' => ServiceType::Ride,
                'title' => 'Colombo to Galle Coast Chauffeured Charter (Synthetic)',
                'summary' => 'Private point-to-point chauffeured SUV charter along Sri Lanka’s southern corridor with transparent upfront estimate.',
                'description_markdown' => "### Included Charter Highlights\n- Dedicated permanent-assigned driver for the selected fleet vehicle\n- Clear pre-calculated distance estimate before booking\n- 15-minute checkout hold upon vehicle selection",
                'preset_payload' => [
                    'origin' => 'Colombo Fort',
                    'destination' => 'Galle Fort',
                    'passenger_count' => 3,
                    'luggage_count' => 3,
                    'media_slot' => 'package.galle_coast_charter',
                ],
                'image_path' => '/images/packages/pkg-galle-coast-charter.webp',
                'image_alt' => 'Private touring sedan on coastal Sri Lankan avenue (Staging Synthetic)',
                'is_featured' => true,
                'priority' => 40,
            ],
            [
                'slug' => 'synth-colombo-ella-hill-country-ride',
                'service_type' => ServiceType::Ride,
                'title' => 'Colombo to Ella Scenic Hill Country Charter (Synthetic)',
                'summary' => 'Full-day private chauffeured transfer climbing into Sri Lanka’s tea highlands with optional scenic en-route stops.',
                'description_markdown' => "### Included Charter Highlights\n- Experienced highland chauffeur dedicated to your exact vehicle\n- Flexible en-route stop planning up to 10 waypoints\n- Transparent mileage & waiting breakdown before holding vehicle",
                'preset_payload' => [
                    'origin' => 'Colombo Central',
                    'destination' => 'Ella Town Highlands',
                    'passenger_count' => 4,
                    'luggage_count' => 4,
                    'media_slot' => 'package.kandy_ella_highlands',
                ],
                'image_path' => '/images/packages/pkg-kandy-ella-highlands.webp',
                'image_alt' => 'Chauffeured crossover ascending emerald Sri Lankan tea hills (Staging Synthetic)',
                'is_featured' => false,
                'priority' => 30,
            ],
            [
                'slug' => 'synth-south-coast-self-drive-rent',
                'service_type' => ServiceType::Rent,
                'title' => 'Colombo Hub 3-Day Self-Drive Package (Synthetic)',
                'summary' => 'Three-day self-drive rental collection from our Colombo hub with 100 km daily allowance and documented vehicle handover.',
                'description_markdown' => "### Included Self-Drive Terms\n- 100 km daily mileage allowance included per rental day\n- Valid international driving permit (IDP) verification\n- Exact vehicle photographic handover at collection",
                'preset_payload' => [
                    'duration_days' => 3,
                    'pickup_location_text' => 'Colombo Hub',
                    'return_location_text' => 'Colombo Hub',
                    'driver_age' => 30,
                    'media_slot' => 'package.colombo_self_drive',
                ],
                'image_path' => '/images/packages/pkg-colombo-self-drive.webp',
                'image_alt' => 'Compact touring crossover beside Colombo courtyard (Staging Synthetic)',
                'is_featured' => false,
                'priority' => 20,
            ],
            [
                'slug' => 'synth-island-grand-tour-self-drive-rent',
                'service_type' => ServiceType::Rent,
                'title' => 'Coast & Highlands 7-Day Self-Drive Package (Synthetic)',
                'summary' => 'Week-long independent Sri Lanka itinerary vehicle hire with clear deposit rules, cumulative 700 km allowance, and Colombo handover.',
                'description_markdown' => "### Included Self-Drive Terms\n- Cumulative 700 km mileage inclusion across 7 × 24-hour hire cycles\n- Comprehensive insurance coverage & transparent excess limit\n- In-person passport, licence & IDP verification at collection",
                'preset_payload' => [
                    'duration_days' => 7,
                    'pickup_location_text' => 'Colombo Hub',
                    'return_location_text' => 'Colombo Hub',
                    'driver_age' => 32,
                    'media_slot' => 'package.negombo_coast_rent',
                ],
                'image_path' => '/images/packages/pkg-negombo-coast-rent.webp',
                'image_alt' => 'Self-drive crossover parked beside Negombo lagoon promenade (Staging Synthetic)',
                'is_featured' => true,
                'priority' => 10,
            ],
        ];

        $seededDeals = [];
        foreach ($dealDefinitions as $dDef) {
            $seededDeals[$dDef['slug']] = Deal::updateOrCreate(
                ['slug' => $dDef['slug']],
                [
                    'service_type' => $dDef['service_type'],
                    'title' => $dDef['title'],
                    'summary' => $dDef['summary'],
                    'description_markdown' => $dDef['description_markdown'],
                    'preset_payload' => $dDef['preset_payload'],
                    'image_path' => $dDef['image_path'],
                    'image_alt' => $dDef['image_alt'],
                    'image_source' => 'Spinellanka Editorial Staging Art (CHG-003)',
                    'image_approver' => 'Project Lead',
                    'image_approved_at' => $dealEffective,
                    'status' => DealStatus::Published,
                    'is_featured' => $dDef['is_featured'],
                    'priority' => $dDef['priority'],
                    'published_at' => $dealEffective,
                    'expires_at' => null,
                ],
            );
        }

        $rideDeal = $seededDeals['synth-colombo-galle-chauffeured-ride'];
        $ridePromo = Promotion::updateOrCreate(
            ['code' => 'SYNTH-RIDE-10'],
            [
                'name' => 'Coastal Charter 10% Staging Offer (Synthetic)',
                'explanation' => 'Synthetic deal-scoped staging promotion applying 10% off the Colombo–Galle chauffeured charter.',
                'scope' => PromotionScope::Deal,
                'service_type' => ServiceType::Ride,
                'deal_id' => $rideDeal->id,
                'discount_type' => PromotionDiscountType::PercentageBasisPoints,
                'discount_value' => 1000,
                'currency' => 'USD',
                'status' => PromotionStatus::Active,
                'priority' => 20,
                'starts_at' => $dealEffective,
                'ends_at' => null,
            ],
        );

        if ($rideDeal->promotion_id !== $ridePromo->id) {
            $rideDeal->update(['promotion_id' => $ridePromo->id]);
        }

        // 8. Default staging Owner/Admin account (non-production only)
        $ownerRole = SpatieRole::findOrCreate(StaffRole::OwnerAdmin->value, 'web');
        $stagingAdmin = User::query()->firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin'),
                'is_active' => true,
                'must_change_password' => false,
                'is_demo_account' => false,
                'token_version' => 1,
            ],
        );
        if (! $stagingAdmin->hasRole($ownerRole->name)) {
            $stagingAdmin->assignRole($ownerRole);
        }

        // 9. Ensure header WhatsApp CTA and full payment options strip are configured in staging
        $siteSettings = app(SiteSettingsService::class);
        if (blank($siteSettings->get('contact.whatsapp'))) {
            $siteSettings->saveGroup('contact', [
                'contact.whatsapp' => '+94 71 377 8888',
            ], $stagingAdmin, 'staging.contact_seeded');
        }
        if (blank($siteSettings->get('payments.enabled_methods'))) {
            $siteSettings->saveGroup('payments', [
                'payments.enabled_methods' => 'google_pay,apple_pay,paypal,stripe,paytm,bank_transfer,visa,mastercard,amex,lankaqr,cash_on_arrival',
            ], $stagingAdmin, 'staging.payments_seeded');
        }

        // 10. Featured traveler reviews across all four services (automatically excluded in production)
        $reviewTime = Carbon::parse('2026-11-28 10:00:00', 'Asia/Colombo');
        $featuredReviews = [
            [
                'traveler_name' => 'Charlotte Evans',
                'traveler_country' => 'United Kingdom',
                'service_type' => ServiceType::AirportPickup,
                'source' => ReviewSource::Direct,
                'rating' => 5,
                'title' => 'Effortless midnight arrival at Bandaranaike Airport',
                'review_text' => 'Our flight landed forty minutes behind schedule, yet our chauffeur was waiting at the arrivals hall with a welcome board and took us straight down the Southern Expressway to Galle.',
                'display_order' => 1,
                'days_ago' => 14,
            ],
            [
                'traveler_name' => 'Lukas Weber',
                'traveler_country' => 'Germany',
                'service_type' => ServiceType::Ride,
                'source' => ReviewSource::Google,
                'rating' => 5,
                'title' => 'Seamless multi-stop journey from Colombo to Ella',
                'review_text' => 'Having a dedicated vehicle and chauffeur for our hill-country itinerary made stops in Kandy and tea estates effortless. Pricing matched the advance estimate down to the dollar.',
                'display_order' => 2,
                'days_ago' => 11,
            ],
            [
                'traveler_name' => 'Hannah Mitchell',
                'traveler_country' => 'Australia',
                'service_type' => ServiceType::Rent,
                'source' => ReviewSource::Direct,
                'rating' => 5,
                'title' => 'Well-maintained SUV and clear self-drive handover',
                'review_text' => 'Pickup at the Colombo office took less than fifteen minutes, the inspection checklist was thorough, and the mileage allowance covered our entire week around the south coast.',
                'display_order' => 3,
                'days_ago' => 7,
            ],
            [
                'traveler_name' => 'Daniel Tan',
                'traveler_country' => 'Singapore',
                'service_type' => ServiceType::AirportTransfer,
                'source' => ReviewSource::Direct,
                'rating' => 5,
                'title' => 'Punctual early-morning departure transfer to CMB',
                'review_text' => 'Spinellanka recommended the right pickup buffer from Kandy for our morning flight. The sedan arrived early, drove smoothly, and got us to check-in with plenty of time.',
                'display_order' => 4,
                'days_ago' => 4,
            ],
        ];

        foreach ($featuredReviews as $item) {
            $submittedAt = $reviewTime->copy()->subDays($item['days_ago']);

            Review::query()->updateOrCreate(
                [
                    'traveler_name' => $item['traveler_name'],
                    'service_type' => $item['service_type']->value,
                ],
                [
                    'booking_id' => null,
                    'traveler_country' => $item['traveler_country'],
                    'rating' => $item['rating'],
                    'title' => $item['title'],
                    'review_text' => $item['review_text'],
                    'source' => $item['source']->value,
                    'status' => ReviewStatus::Published->value,
                    'is_featured' => true,
                    'verified_trip' => false,
                    'is_sample' => false,
                    'display_order' => $item['display_order'],
                    'submitted_at' => $submittedAt,
                    'moderated_at' => $submittedAt->copy()->addHours(4),
                ],
            );
        }
    }
}
