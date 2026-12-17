<?php

declare(strict_types=1);

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\ContactType;
use App\Domain\Booking\Enums\ReviewStatus;
use App\Domain\Booking\Services\BookingLifecycleService;
use App\Domain\Booking\ServiceType;
use App\Domain\Offers\Services\ReviewService;
use App\Models\Booking;
use App\Models\BookingContact;
use App\Models\OutboxEvent;
use App\Models\Review;
use Carbon\Carbon;
use Database\Seeders\SampleReviewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->lifecycleService = app(BookingLifecycleService::class);
    $this->reviewService = app(ReviewService::class);
});

test('completing a confirmed booking transitions status to completed, creates review invitation, and queues outbox event', function (): void {
    $booking = Booking::factory()->create([
        'status' => BookingStatus::Confirmed,
        'service_type' => ServiceType::AirportPickup,
    ]);

    BookingContact::factory()->create([
        'booking_id' => $booking->id,
        'type' => ContactType::LeadTraveler,
        'first_name' => 'Dr. Aris',
        'last_name' => 'Thorne',
        'email' => 'aris@example.com',
        'phone' => '+447700900077',
    ]);

    $completed = $this->lifecycleService->complete($booking);

    expect($completed->status)->toBe(BookingStatus::Completed);

    // Verify Review record created
    $review = Review::where('booking_id', $booking->id)->first();
    expect($review)->not->toBeNull()
        ->and($review->traveler_name)->toBe('Dr. Aris Thorne')
        ->and($review->status)->toBe(ReviewStatus::PendingModeration)
        ->and($review->verified_trip)->toBeTrue()
        ->and($review->invitation_token)->not->toBeEmpty()
        ->and($review->invited_at)->not->toBeNull();

    // Verify outbox message recorded
    $outbox = OutboxEvent::where('event_type', 'booking.review_invited')
        ->where('aggregate_id', $booking->id)
        ->first();

    expect($outbox)->not->toBeNull()
        ->and($outbox->payload['reference'])->toBe($booking->reference)
        ->and($outbox->payload['review_url'])->toContain($review->invitation_token);
});

test('cannot complete booking if status is not confirmed', function (): void {
    $booking = Booking::factory()->create([
        'status' => BookingStatus::Submitted,
    ]);

    expect(fn () => $this->lifecycleService->complete($booking))
        ->toThrow(InvalidArgumentException::class, 'Must be confirmed');
});

test('traveler can view review form and submit feedback via valid invitation token', function (): void {
    $booking = Booking::factory()->create([
        'status' => BookingStatus::Confirmed,
    ]);

    BookingContact::factory()->create([
        'booking_id' => $booking->id,
        'type' => ContactType::LeadTraveler,
        'first_name' => 'Elena',
        'last_name' => 'Rostova',
    ]);

    $this->lifecycleService->complete($booking);

    $review = Review::where('booking_id', $booking->id)->firstOrFail();

    // Form page renders
    $this->get(route('reviews.submit', $review->invitation_token))
        ->assertOk()
        ->assertSee('Elena Rostova')
        ->assertSee($booking->reference)
        ->assertSee('Overall Journey Rating');

    // Submit review
    $response = $this->post(route('reviews.store', $review->invitation_token), [
        'rating' => 5,
        'traveler_name' => 'Elena R.',
        'title' => 'Flawless arrival in Colombo',
        'review_text' => 'The chauffeur was waiting with a clear nameboard at CMB. Highly professional ride to Galle.',
    ]);

    $response->assertRedirect(route('reviews.submit', $review->invitation_token));

    $review->refresh();
    expect($review->rating)->toBe(5)
        ->and($review->traveler_name)->toBe('Elena R.')
        ->and($review->title)->toBe('Flawless arrival in Colombo')
        ->and($review->review_text)->toContain('chauffeur was waiting')
        ->and($review->submitted_at)->not->toBeNull()
        ->and($review->status)->toBe(ReviewStatus::PendingModeration);

    // Cannot submit again
    $secondAttempt = $this->post(route('reviews.store', $review->invitation_token), [
        'rating' => 4,
        'traveler_name' => 'Elena R.',
        'review_text' => 'Attempting duplicate submission.',
    ]);
    $secondAttempt->assertRedirect(route('reviews.submit', $review->invitation_token));
    $secondAttempt->assertSessionHas('info');
});

test('invalid review invitation token returns 404', function (): void {
    $this->get(route('reviews.submit', 'non-existent-token-12345'))
        ->assertNotFound();

    $this->post(route('reviews.store', 'non-existent-token-12345'), [
        'rating' => 5,
        'traveler_name' => 'Ghost',
        'review_text' => 'Invalid attempt',
    ])->assertNotFound();
});

test('Ride service page only displays verified reviews when published and featured', function (): void {
    $booking = Booking::factory()->create(['status' => BookingStatus::Completed]);

    // Review pending moderation: should NOT appear on Ride service page
    $pendingReview = Review::factory()->create([
        'booking_id' => $booking->id,
        'traveler_name' => 'Pending Traveler',
        'service_type' => ServiceType::Ride,
        'rating' => 5,
        'review_text' => 'Pending feedback should not be public.',
        'status' => ReviewStatus::PendingModeration,
        'is_featured' => true,
    ]);

    $home = $this->get(route('services.show', 'ride'));
    $home->assertOk()
        ->assertDontSee('Pending Traveler')
        ->assertSee('No verified traveler reviews published yet');

    // Sample or unverified reviews must never leak into production public surfaces
    app()->detectEnvironment(fn () => 'production');
    Review::factory()->create([
        'booking_id' => null,
        'traveler_name' => 'Sample Reviewer Production Check',
        'service_type' => ServiceType::Ride,
        'rating' => 5,
        'title' => 'Sample feedback must hide in production',
        'review_text' => 'Hidden when live.',
        'status' => ReviewStatus::Published,
        'is_featured' => true,
        'is_sample' => true,
        'verified_trip' => false,
    ]);
    $this->get(route('services.show', 'ride'))
        ->assertOk()
        ->assertDontSee('Sample Reviewer Production Check')
        ->assertSee('No verified traveler reviews published yet');

    app()->detectEnvironment(fn () => 'testing');

    // Moderate and publish review
    $pendingReview->update([
        'status' => ReviewStatus::Published,
        'is_featured' => true,
        'is_sample' => false,
        'verified_trip' => true,
        'display_order' => 1,
        'submitted_at' => Carbon::now('Asia/Colombo'),
    ]);

    $homePublished = $this->get(route('services.show', 'ride'));
    $homePublished->assertOk()
        ->assertSee('Ride Traveler Reviews')
        ->assertSee('Pending Traveler')
        ->assertSee('Verified trip')
        ->assertSee('Pending feedback should not be public.')
        ->assertDontSee('★ 4.9 on Trustpilot');
});

test('review service ordering and sample reviews seeder behave deterministically and respect production guards', function (): void {
    (new SampleReviewsSeeder)->run();
    (new SampleReviewsSeeder)->run();

    expect(Review::where('is_sample', true)->count())->toBe(4);

    // Ordering respects display_order ascending
    $published = $this->reviewService->getPublishedReviews();
    expect($published->pluck('display_order')->all())->toBe([1, 2, 3, 4]);

    // Update display order and verifyReview flow
    $first = $published->firstOrFail();
    $this->reviewService->updateDisplayOrder($first, 10);
    expect($first->fresh()->display_order)->toBe(10);

    // Production excludes sample reviews seeded for staging
    app()->detectEnvironment(fn () => 'production');
    expect($this->reviewService->getPublishedReviews())->toBeEmpty()
        ->and($this->reviewService->getFeaturedReviews())->toBeEmpty();
});
