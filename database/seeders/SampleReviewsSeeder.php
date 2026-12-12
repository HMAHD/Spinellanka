<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Booking\Enums\ReviewSource;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\ServiceType;
use App\Models\Review;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local/demo/staging showcase review cards clearly marked `is_sample = true`.
 * Strictly blocked in production environments.
 */
class SampleReviewsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || ! app()->environment(['local', 'testing']) && ! config('installer.demo_mode')) {
            throw new RuntimeException('SampleReviewsSeeder is blocked in production environments.');
        }

        $now = Carbon::now('Asia/Colombo');

        $samples = [
            [
                'service_type' => ServiceType::AirportPickup,
                'traveler_name' => 'Sample Traveler A (Demo)',
                'traveler_country' => 'GB',
                'rating' => 5,
                'title' => 'Sample Airport Pickup Review',
                'review_text' => 'Sample client-review feedback card demonstrating how verified CMB arrival pickup reviews render once published by staff.',
                'display_order' => 1,
            ],
            [
                'service_type' => ServiceType::Ride,
                'traveler_name' => 'Sample Traveler B (Demo)',
                'traveler_country' => 'DE',
                'rating' => 5,
                'title' => 'Sample Multi-Stop Ride Review',
                'review_text' => 'Sample client-review card illustrating a published multi-stop chauffeured journey review. Replaced automatically by verified guest feedback in production.',
                'display_order' => 2,
            ],
            [
                'service_type' => ServiceType::Rent,
                'traveler_name' => 'Sample Traveler C (Demo)',
                'traveler_country' => 'AU',
                'rating' => 5,
                'title' => 'Sample Self-Drive Rent Review',
                'review_text' => 'Sample self-drive vehicle hire review layout for client review. Shows verified-trip and Sample labeling in non-production preview mode.',
                'display_order' => 3,
            ],
            [
                'service_type' => ServiceType::AirportTransfer,
                'traveler_name' => 'Sample Traveler D (Demo)',
                'traveler_country' => 'SG',
                'rating' => 5,
                'title' => 'Sample Airport Departure Review',
                'review_text' => 'Sample departure transfer feedback preview showing Asia/Colombo timing and staff-confirmed service moderation flow.',
                'display_order' => 4,
            ],
        ];

        foreach ($samples as $item) {
            Review::query()->updateOrCreate(
                [
                    'title' => $item['title'],
                    'is_sample' => true,
                ],
                [
                    'booking_id' => null,
                    'traveler_name' => $item['traveler_name'],
                    'traveler_country' => $item['traveler_country'],
                    'service_type' => $item['service_type']->value,
                    'rating' => $item['rating'],
                    'review_text' => $item['review_text'],
                    'source' => ReviewSource::Direct->value,
                    'status' => ReviewStatus::Published->value,
                    'is_featured' => true,
                    'verified_trip' => false,
                    'is_sample' => true,
                    'display_order' => $item['display_order'],
                    'submitted_at' => $now->copy()->subDays(2),
                    'moderated_at' => $now->copy()->subDay(),
                ]
            );
        }
    }
}
