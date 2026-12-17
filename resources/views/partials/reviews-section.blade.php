@php
  /** @var \Illuminate\Support\Collection<int, \App\Models\Review> $reviews */
  $reviews = $reviews ?? collect();
  $sectionTitle = $sectionTitle ?? 'Verified traveler reviews';
  $sectionIntro = $sectionIntro ?? 'Feedback recorded only from completed, moderated trips — shown with Sample tags in staging and verified records only in production.';
  $headingId = $headingId ?? 'reviews-section-title';
  $emptyLabel = $emptyLabel ?? 'No verified traveler reviews published yet';
  $emptyBody = $emptyBody ?? 'LankaRide publishes traveler feedback only after a completed booking has been verified and approved by operations. Verified experiences will appear here as trips conclude.';
  $serviceContextLabel = $serviceContextLabel ?? null;
@endphp

<section id="reviews" class="section @if($altSurface ?? false) section-alt @endif" aria-labelledby="{{ $headingId }}">
  <div class="section-inner">
    <div class="section-head">
      <div>
        <span class="eyebrow">Traveler experiences</span>
        <h2 id="{{ $headingId }}">{{ $sectionTitle }}</h2>
      </div>
      <p>{{ $sectionIntro }}</p>
    </div>

    @if($reviews->isNotEmpty())
      <div class="review-ledger">
        @foreach($reviews as $review)
          @php
            $isSampleReview = ! app()->isProduction() && (
              $review->isSample()
              || str_starts_with((string) $review->traveler_name, 'SYNTH-')
              || str_contains((string) $review->traveler_name, 'Synthetic')
            );
            $ratingValue = is_numeric($review->rating) ? (int) $review->rating : 0;
            $hasValidRating = $ratingValue >= 1 && $ratingValue <= 5;
            $initials = collect(explode(' ', trim((string) $review->traveler_name)))
              ->filter()
              ->take(2)
              ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
              ->implode('');
          @endphp
          <article class="review-row" data-review-card>
            <header class="review-header">
              <div class="review-author-wrap">
                <div class="review-avatar" aria-hidden="true">
                  @if(!empty($review->avatar_path))
                    <img src="{{ Storage::disk('public')->url($review->avatar_path) }}" alt="" loading="lazy" width="40" height="40" style="border-radius:50%;object-fit:cover">
                  @else
                    {{ $initials !== '' ? $initials : 'SL' }}
                  @endif
                </div>
                <div class="review-author-text">
                  <strong class="review-author-name">{{ $review->traveler_name }}</strong>
                  @if($review->traveler_country)
                    <span class="review-author-country">{{ $review->traveler_country }}</span>
                  @endif
                </div>
              </div>

              @if($hasValidRating)
                <div class="review-stars">
                  <span class="visually-hidden">{{ $ratingValue }} out of 5 stars</span>
                  @for($star = 1; $star <= 5; $star++)
                    <svg
                      class="{{ $star <= $ratingValue ? 'review-star-filled' : 'review-star-empty' }}"
                      width="15"
                      height="15"
                      viewBox="0 0 20 20"
                      fill="currentColor"
                      aria-hidden="true"
                    >
                      <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.967a1 1 0 0 0 .95.69h4.171c.969 0 1.371 1.24.588 1.81l-3.374 2.452a1 1 0 0 0-.364 1.118l1.287 3.966c.3.921-.755 1.688-1.539 1.118l-3.374-2.452a1 1 0 0 0-1.175 0l-3.374 2.452c-.784.57-1.838-.197-1.539-1.118l1.287-3.966a1 1 0 0 0-.364-1.118L2.054 9.394c-.783-.57-.38-1.81.588-1.81h4.171a1 1 0 0 0 .95-.69l1.286-3.967Z"/>
                    </svg>
                  @endfor
                </div>
              @endif
            </header>

            @if($review->title)
              <h3 class="review-title">{{ $review->title }}</h3>
            @endif

            <blockquote class="review-quote">
              <p>&ldquo;{{ $review->review_text }}&rdquo;</p>
            </blockquote>

            <footer class="review-meta-footer">
              <div class="badge-row">
                <span class="badge badge-service">{{ $review->service_type->label() }}</span>
                @if($review->verified_trip && ! $isSampleReview)
                  <span class="badge badge-verified">
                    <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true">
                      <path d="M3.5 8.5L6.5 11.5L12.5 5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Verified trip
                  </span>
                @endif
                @if($isSampleReview)
                  <span class="badge badge-sample">Sample review</span>
                @endif
              </div>
              <span class="review-source-meta">
                {{ $review->source->label() }}@if($review->submitted_at) &middot; {{ $review->submitted_at->timezone('Asia/Colombo')->format('M Y') }}@endif
              </span>
            </footer>
          </article>
        @endforeach
      </div>
    @else
      <div class="review-empty-state" role="region" aria-label="Traveler feedback status">
        <div class="review-empty-copy">
          <h3>{{ $emptyLabel }}</h3>
          <p>{{ $emptyBody }}</p>
        </div>
        <div class="review-empty-actions">
          @if($serviceContextLabel)
            <span class="review-empty-context">Verified submissions for {{ $serviceContextLabel }} follow trip completion</span>
          @else
            <a class="button ghost" href="{{ route('how-it-works') }}">How review verification works</a>
          @endif
        </div>
      </div>
    @endif
  </div>
</section>

