@extends('layouts.app')

@section('title', 'Spinellanka — Transport planned before you arrive')
@section('meta_description', 'Choose Airport Pickup, Airport Transfer, Ride, or Rent for an advance transport request in Sri Lanka.')

@section('content')
@php
  $heroLeadDeal = isset($featuredDeals) ? $featuredDeals->first(fn ($d) => $d->isMediaApproved() && $d->image_path) : null;
  $heroImage = $heroLeadDeal?->image_path ?? asset('images/hero-transport.webp');
  $serviceArtwork = [
    'airport_pickup' => asset('images/deal-airport-pickup.webp'),
    'airport_transfer' => asset('images/deal-airport-transfer.webp'),
    'ride' => asset('images/deal-ride.webp'),
    'rent' => asset('images/deal-rent.webp'),
  ];
@endphp

<main id="main-content">
  <section class="home-hero" aria-labelledby="page-title">
    <img class="home-hero-background" src="{{ $heroImage }}" alt="" width="1280" height="720" fetchpriority="high" decoding="async">
    <div class="home-hero-copy">
      <h1 id="page-title" tabindex="-1">Transport planned ahead</h1>
      <p>Choose your journey across Sri Lanka, then select the exact vehicle that suits your plans. Every request is reviewed by our team.</p>
      <dl class="home-assurances" aria-label="How booking works">
        <div><dt>Four ways to travel</dt><dd>Choose the right service for your trip</dd></div>
        <div><dt>Exact vehicle</dt><dd>See the vehicle you request</dd></div>
        <div><dt>Sri Lanka time</dt><dd>Plan around the local schedule</dd></div>
        <div><dt>Staff reviewed</dt><dd>Pending until staff confirms</dd></div>
      </dl>
    </div>
  </section>

  <section class="home-booking-hub" id="service-desk" aria-labelledby="services-title" data-service-hub>
    <div class="home-hub-heading">
      <div>
        <span class="home-hub-kicker">Your journey begins here</span>
        <h2 id="services-title">Choose your service</h2>
      </div>
      <p>Find the service that matches your trip. Add journey details on the next screen, where availability is checked against the exact fleet.</p>
    </div>
    <div class="home-hub-tabs" role="tablist" aria-label="Travel services">
      @foreach(['ride', 'rent', 'airport_pickup', 'airport_transfer'] as $serviceKey)
        @php $tabService = collect($services)->first(fn ($item) => $item->value === $serviceKey); @endphp
        <button type="button" id="tab-{{ $serviceKey }}" role="tab" aria-controls="panel-{{ $serviceKey }}" aria-selected="{{ $serviceKey === 'ride' ? 'true' : 'false' }}" tabindex="{{ $serviceKey === 'ride' ? '0' : '-1' }}">{{ $tabService->label() }}</button>
      @endforeach
    </div>
    @foreach(['ride', 'rent', 'airport_pickup', 'airport_transfer'] as $serviceKey)
      @php
        $panelService = collect($services)->first(fn ($item) => $item->value === $serviceKey);
        $panelDeals = $dealsByService[$serviceKey] ?? collect();
      @endphp
      <div class="home-hub-panel" id="panel-{{ $serviceKey }}" role="tabpanel" aria-labelledby="tab-{{ $serviceKey }}" data-hub-panel @if($serviceKey !== 'ride') hidden @endif>
        <div class="home-hub-workspace">
          <div class="home-hub-intro">
            <span class="home-hub-mode">{{ $panelService->includesDriver() ? 'With a driver' : 'Self-drive' }}</span>
            <h3>{{ $panelService->label() }}</h3>
            <p>{{ $panelService->summary() }}</p>
          </div>
          <form class="home-hub-search {{ $serviceKey === 'ride' ? 'has-three-fields' : '' }}" action="{{ route('booking.start', ['service' => str_replace('_', '-', $serviceKey)]) }}" method="POST" aria-label="Begin {{ $panelService->label() }} booking">
            @csrf
            @if($serviceKey === 'airport_pickup')
              <label><span>Destination</span><input name="destination_text" type="text" maxlength="500" placeholder="Hotel or address" autocomplete="street-address"></label>
              <label><span>Arrival date · Sri Lanka time</span><input name="arrival_date" type="date" min="{{ now('Asia/Colombo')->format('Y-m-d') }}"></label>
            @elseif($serviceKey === 'airport_transfer')
              <label><span>Pickup location</span><input name="origin_text" type="text" maxlength="500" placeholder="Hotel or address" autocomplete="street-address"></label>
              <label><span>Departure date · Sri Lanka time</span><input name="departure_date" type="date" min="{{ now('Asia/Colombo')->format('Y-m-d') }}"></label>
            @elseif($serviceKey === 'rent')
              <label><span>Collection location</span><input name="pickup_location_text" type="text" maxlength="500" placeholder="Office, airport, or hotel" autocomplete="street-address"></label>
              <label><span>Pickup date · Sri Lanka time</span><input name="pickup_date" type="date" min="{{ now('Asia/Colombo')->format('Y-m-d') }}"></label>
            @else
              <label><span>Pickup location</span><input name="origin_text" type="text" maxlength="500" placeholder="Hotel or address" autocomplete="street-address"></label>
              <label><span>Destination</span><input name="destination_text" type="text" maxlength="500" placeholder="Where are you going?" autocomplete="street-address"></label>
              <label><span>Pickup date · Sri Lanka time</span><input name="pickup_date" type="date" min="{{ now('Asia/Colombo')->format('Y-m-d') }}"></label>
            @endif
            <button class="primary-action" type="submit">Continue <span aria-hidden="true">&rarr;</span></button>
          </form>
          <p class="home-hub-note">Advance booking &middot; Exact vehicle selection &middot; Pending staff confirmation</p>
        </div>
        @if($panelDeals->isNotEmpty())
          <div class="home-hub-deals">
            <div class="band-header"><h3>Packages for {{ $panelService->label() }}</h3><a class="text-action" href="{{ route('deals.index', ['service' => $serviceKey]) }}">View all packages &rarr;</a></div>
            <div class="deals-grid">
              @foreach($panelDeals as $deal)
                @include('partials.deal-card', ['deal' => $deal, 'fallbackArt' => $serviceArtwork[$serviceKey]])
              @endforeach
            </div>
          </div>
        @endif
      </div>
    @endforeach
    <noscript>
      <nav class="home-hub-no-js" aria-label="Other booking services">
        @foreach($services as $service)
          <a href="{{ route('booking.'.str_replace('_', '-', $service->value)) }}">Book {{ $service->label() }}</a>
        @endforeach
      </nav>
    </noscript>
  </section>

  <section class="home-fleet" aria-labelledby="home-fleet-title">
    <header class="section-intro"><h2 id="home-fleet-title">Choose your vehicle</h2><p>Explore the exact vehicles available in our verified fleet. Booking availability depends on your service and dates.</p></header>
    @if($featuredVehicles->isNotEmpty())
      <div class="fleet-grid">
        @foreach($featuredVehicles as $vehicle)
          <article class="fleet-card">
            @if($vehicle->publicApprovedMedia->isNotEmpty())
              <img class="fleet-card-media" src="{{ $vehicle->publicApprovedMedia->first()->getUrl() }}" alt="{{ $vehicle->publicApprovedMedia->first()->alt_text }}" width="640" height="420" loading="lazy">
            @else
              <div class="fleet-card-media fleet-media-empty">Approved photography pending</div>
            @endif
            <h3><a class="fleet-title-link" href="{{ route('fleet.show', $vehicle) }}">{{ $vehicle->public_name }}</a></h3>
            <div class="fleet-card-body"><p>{{ $vehicle->passenger_capacity }} passengers &middot; {{ $vehicle->luggage_capacity }} bags</p></div>
            <footer class="fleet-card-footer"><a class="text-action" href="{{ route('fleet.show', $vehicle) }}">Inspect vehicle &rarr;</a></footer>
          </article>
        @endforeach
      </div>
    @else
      <p class="home-fleet-empty">Fleet details will appear once vehicle records and photography are verified.</p>
    @endif
    <a class="text-action" href="{{ route('fleet.index') }}">Explore the fleet &rarr;</a>
  </section>

  <section class="request-process" id="process" aria-labelledby="process-title">
    <header class="section-intro section-intro-on-dark" data-reveal>
      <h2 id="process-title">A clear request process</h2>
      <p>Pricing, availability, and booking actions arrive only with verified fleet and provider data.</p>
    </header>

    <ol class="process-steps" data-reveal>
      <li>
        <strong>Choose a service</strong>
        <span>Start with the travel need that matches your plan.</span>
      </li>
      <li>
        <strong>Select an exact vehicle</strong>
        <span>Review the vehicle and estimate before submitting.</span>
      </li>
      <li>
        <strong>Send your request</strong>
        <span>Share the traveler details for staff review.</span>
      </li>
      <li>
        <strong>Get confirmation</strong>
        <span>Staff checks availability and confirms your request.</span>
      </li>
    </ol>
  </section>

  @if(isset($featuredReviews) && $featuredReviews->isNotEmpty())
    <section class="home-verified-reviews" aria-labelledby="reviews-section-title">
      <header class="section-intro-centered" data-reveal>
        <p class="home-review-label">Reviews from completed journeys</p>
        <h2 id="reviews-section-title">Traveler Experiences</h2>
        <p>Authentic feedback from international guests who completed verified chauffeured and self-drive bookings with us.</p>
      </header>

      <div class="reviews-grid">
        @foreach($featuredReviews as $review)
          <article class="review-card" data-reveal>
            <div>
              <div class="review-card-top">
                <div class="review-stars" aria-label="{{ $review->rating }} out of 5 stars">
                  @for($i = 0; $i < $review->rating; $i++)&#9733;@endfor
                </div>
                <span class="review-verified-badge">
                  <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M8 1.5L13.5 3.7V7.8C13.5 11.1 11.2 13.7 8 14.5C4.8 13.7 2.5 11.1 2.5 7.8V3.7L8 1.5Z"/>
                    <path d="M5.7 8.1L7.3 9.7L10.5 6.4" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                  Verified Journey
                </span>
              </div>

              @if($review->title)
                <h3 class="review-title">&ldquo;{{ $review->title }}&rdquo;</h3>
              @endif

              <p class="review-quote">{{ $review->review_text }}</p>
            </div>

            <footer class="review-card-footer">
              <div>
                <div class="review-author">{{ $review->traveler_name }}</div>
                @if($review->traveler_country)
                  <div class="review-country">{{ $review->traveler_country }}</div>
                @endif
              </div>
              @if($review->service_type)
                <span class="review-service-label">{{ $review->service_type->label() }}</span>
              @endif
            </footer>
          </article>
        @endforeach
      </div>
    </section>
  @endif

  <section class="home-faq" aria-labelledby="home-faq-title">
    <div><h2 id="home-faq-title">A few useful answers</h2><p>Plan with a clear understanding of what happens after you submit a request.</p><a class="text-action" href="{{ route('help') }}">All help topics &rarr;</a></div>
    <div class="home-faq-list">
      <details><summary>Is my request confirmed immediately?</summary><p>No. Our team checks availability and confirms your request after reviewing the details.</p></details>
      <details><summary>Can I choose a specific vehicle?</summary><p>Yes. You choose one exact available vehicle during the booking process.</p></details>
      <details><summary>Which time zone should I use?</summary><p>Enter travel dates and times in Sri Lanka time (Asia/Colombo).</p></details>
      <details><summary>Do I need an account?</summary><p>No. You receive a private link to manage your request.</p></details>
    </div>
  </section>

  <section class="home-closing" aria-labelledby="closing-title" data-reveal>
    <div>
      <h2 id="closing-title">Start with the journey</h2>
      <p>No price or vehicle detail appears until verified data is available.</p>
    </div>
    <a class="primary-action" href="#service-desk">Choose your service</a>
  </section>

</main>
@endsection
