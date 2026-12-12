@extends('layouts.app')

@section('title', 'Spinellanka — Sri Lanka, driven around you')
@section('meta_description', 'Advance-booked Ride, Rent, Airport Transfer, and Airport Pickup in Sri Lanka with exact vehicle selection and pending staff confirmation.')

@section('content')
@php
  $heroLeadDeal = isset($featuredDeals) ? $featuredDeals->first(fn ($d) => $d->isMediaApproved() && $d->image_path) : null;
  $heroManaged = $brandMedia['hero.home'] ?? null;
  $heroImage = $heroLeadDeal?->image_path
    ? asset(ltrim((string) $heroLeadDeal->image_path, '/'))
    : (($heroManaged['exists'] ?? false) ? $heroManaged['url'] : null);
  $heroAlt = $heroLeadDeal?->image_alt ?? ($heroManaged['alt'] ?? 'Spinellanka executive vehicle travelling along a Sri Lankan coastal highway at dusk');
  $serviceArtwork = [
    'ride' => ($brandMedia['service.ride']['url'] ?? asset('images/deal-ride.webp')),
    'rent' => ($brandMedia['service.rent']['url'] ?? asset('images/deal-rent.webp')),
    'airport_transfer' => ($brandMedia['service.airport_transfer']['url'] ?? asset('images/deal-airport-transfer.webp')),
    'airport_pickup' => ($brandMedia['service.airport_pickup']['url'] ?? asset('images/deal-airport-pickup.webp')),
  ];
  $serviceCtaLabels = [
    'ride' => 'Book a Ride',
    'rent' => 'Rent a Vehicle',
    'airport_transfer' => 'Book Airport Transfer',
    'airport_pickup' => 'Book Airport Pickup',
  ];
  $launcherConfig = [
    'ride' => [
      'title' => 'Ride — Chauffeured point-to-point or multi-stop',
      'action' => route('booking.ride'),
      'image' => $serviceArtwork['ride'],
      'alt' => $brandMedia['service.ride']['alt'] ?? 'Dark navy touring sedan travelling on a Sri Lankan coastal highway',
      'caption' => 'Chauffeured Ride · multi-stop and return leg planning',
    ],
    'rent' => [
      'title' => 'Rent — Self-drive continuous 24h periods',
      'action' => route('booking.rent'),
      'image' => $serviceArtwork['rent'],
      'alt' => $brandMedia['service.rent']['alt'] ?? 'Sri Lanka Southern Expressway winding through green hills',
      'caption' => 'Self-drive Rent · exact unit chosen upfront, original documents checked at handover',
    ],
    'airport_transfer' => [
      'title' => 'Airport Transfer — Departures to CMB, HRI & JAF',
      'action' => route('booking.airport-transfer'),
      'image' => $serviceArtwork['airport_transfer'],
      'alt' => $brandMedia['service.airport_transfer']['alt'] ?? 'Luggage staged beside a Sri Lankan courtyard portico for morning departure',
      'caption' => 'Airport Transfer · departure timing guidance & luggage fit check',
    ],
    'airport_pickup' => [
      'title' => 'Airport Pickup — Arrivals with meet & greet',
      'action' => route('booking.airport-pickup'),
      'image' => $serviceArtwork['airport_pickup'],
      'alt' => $brandMedia['service.airport_pickup']['alt'] ?? 'Bandaranaike International Airport terminal in Katunayake, Sri Lanka',
      'caption' => 'Airport Pickup · flight context & optional name-board welcome',
    ],
  ];
  $hasDeals = isset($catalogDeals) && $catalogDeals->isNotEmpty();
  $hasPromotions = isset($featuredPromotions) && $featuredPromotions->isNotEmpty();
  $hasFleet = isset($verifiedVehicles) && $verifiedVehicles->isNotEmpty();
  $hasDrivers = isset($verifiedDrivers) && $verifiedDrivers->isNotEmpty();
  $hasReviews = isset($featuredReviews) && $featuredReviews->isNotEmpty();
@endphp

<main id="main-content">
  <section class="surface" aria-labelledby="page-title">
    <div class="marketplace-hero-shell" data-marketplace-hero>
      <div class="marketplace-hero-frame">
        <figure class="marketplace-hero-bg">
          @if($heroImage)
            <picture>
              @if(! $heroLeadDeal && ! empty($heroManaged['avif_srcset']))
                <source type="image/avif" srcset="{{ $heroManaged['avif_srcset'] }}" sizes="100vw">
              @endif
              @if(! $heroLeadDeal && ! empty($heroManaged['webp_srcset']))
                <source type="image/webp" srcset="{{ $heroManaged['webp_srcset'] }}" sizes="100vw">
              @endif
              <img
                id="home-hero-img"
                src="{{ $heroImage }}"
                alt="{{ $heroAlt }}"
                width="1280"
                height="720"
                fetchpriority="high"
                decoding="async"
              >
            </picture>
          @endif
          <div class="marketplace-hero-scrim" aria-hidden="true"></div>
        </figure>

        <div class="marketplace-hero-content">
          <div class="marketplace-hero-headline">
            <h1 id="page-title" tabindex="-1">Sri Lanka, driven around you.</h1>
            <p class="home-hero-lead">Advance-booked Ride, Rent, Airport Transfer, and Airport Pickup across Sri Lanka — with one exact physical vehicle chosen upfront.</p>
          </div>

          <div class="hero-switcher-wrap">
            <p class="hero-switcher-label">Choose a service for quick trip search</p>
            <div
              class="hero-service-switcher"
              role="group"
              aria-label="Choose a service"
              data-hero-switcher
              data-launcher-config="{{ json_encode($launcherConfig, JSON_THROW_ON_ERROR) }}"
            >
              @foreach($services as $service)
                <button
                  class="hero-service-btn"
                  type="button"
                  data-hero-service="{{ $service->value }}"
                  aria-pressed="{{ $service->value === 'ride' ? 'true' : 'false' }}"
                >{{ $service->label() }}</button>
              @endforeach
            </div>
          </div>

          <div id="home-hero-caption" class="hero-caption-line">
            <span>Chauffeured Ride &middot; multi-stop and return leg planning</span>
          </div>
        </div>
      </div>

      <section id="home-launcher" class="hero-launcher" data-booking-launcher aria-label="Quick trip launcher">
        <form id="home-launcher-form" method="GET" action="{{ route('booking.ride') }}">
          <div class="badge-row">
            <strong id="launcher-service-title" class="launcher-service-heading">{{ $launcherConfig['ride']['title'] }}</strong>
            <span class="help-inline">Carries your route &amp; dates straight into live vehicle availability.</span>
          </div>
          <div id="launcher-fields" class="launcher-form-grid">
            <div class="launcher-field">
              <label for="launch-ride-origin">Pickup location</label>
              <input id="launch-ride-origin" name="origin" type="text" placeholder="e.g. Colombo Fort" autocomplete="street-address">
            </div>
            <div class="launcher-field">
              <label for="launch-ride-destination">Destination</label>
              <input id="launch-ride-destination" name="destination" type="text" placeholder="e.g. Galle Fort" autocomplete="street-address">
            </div>
            <div class="launcher-field">
              <label for="launch-ride-date">Travel date</label>
              <input id="launch-ride-date" name="date" type="date" min="{{ now('Asia/Colombo')->format('Y-m-d') }}">
            </div>
            <button type="submit" class="button">Check Available Vehicles</button>
          </div>
          <noscript>
            <div class="badge-row launcher-noscript-links">
              <span>Other services:</span>
              @foreach($services as $service)
                @if($service->value !== 'ride')
                  <a class="button ghost" href="{{ route($service->bookingRouteName()) }}">{{ $serviceCtaLabels[$service->value] ?? $service->label() }}</a>
                @endif
              @endforeach
            </div>
          </noscript>
        </form>
        <p id="launcher-live" class="visually-hidden" role="status" aria-live="polite"></p>
      </section>
    </div>

    <section id="service-desk" class="section" aria-labelledby="services-title">
      <div class="section-head">
        <div>
          <h2 id="services-title">Four ways to travel Sri Lanka in advance.</h2>
          <p class="section-subnote">Chauffeured transfers, multi-stop tours, or self-drive hire</p>
        </div>
        <p class="section-lead">Choose your service below and enter travel dates to inspect real vehicle availability, exact units, and itemized estimates.</p>
      </div>

      <div class="service-desk-rows" data-reveal>
        @foreach($services as $service)
          @php
            $serviceSlot = $brandMedia['service.'.$service->value] ?? null;
            $artSrc = ($serviceSlot['exists'] ?? false) ? $serviceSlot['url'] : ($serviceArtwork[$service->value] ?? asset('images/hero-transport.webp'));
            $matchingDeals = $dealsByService[$service->value] ?? collect();
          @endphp
          <article class="service-desk-row">
            <div class="service-desk-media">
              @if($artSrc)
                <picture>
                  @if(! empty($serviceSlot['avif_srcset']))
                    <source type="image/avif" srcset="{{ $serviceSlot['avif_srcset'] }}" sizes="(min-width: 64rem) 24vw, 100vw">
                  @endif
                  @if(! empty($serviceSlot['webp_srcset']))
                    <source type="image/webp" srcset="{{ $serviceSlot['webp_srcset'] }}" sizes="(min-width: 64rem) 24vw, 100vw">
                  @endif
                  <img
                    src="{{ $artSrc }}"
                    alt="{{ $serviceSlot['alt'] ?? ($service->label() . ' service in Sri Lanka') }}"
                    width="{{ $serviceSlot['width'] ?? 640 }}"
                    height="{{ $serviceSlot['height'] ?? 400 }}"
                    loading="lazy"
                    decoding="async"
                  >
                </picture>
              @else
                <div class="deal-media-fallback"><span class="fallback-badge">{{ $service->label() }}</span></div>
              @endif
            </div>
            <div class="service-desk-body">
              <div class="badge-row">
                <span class="badge badge-service">{{ $service->includesDriver() ? 'Chauffeur included' : 'Self-drive · no chauffeur' }}</span>
                @if($matchingDeals->isNotEmpty())
                  <span class="badge badge-saving">{{ $matchingDeals->count() }} {{ \Illuminate\Support\Str::plural('package', $matchingDeals->count()) }}</span>
                @endif
              </div>
              <h3>{{ $service->label() }}</h3>
              <p>{{ $service->summary() }}</p>
              <a class="button" href="{{ route('services.show', ['service' => $service->value]) }}">{{ $serviceCtaLabels[$service->value] ?? $service->label() }}</a>
            </div>
          </article>
        @endforeach
      </div>
    </section>

    @if($hasDeals)
      <section id="packages" class="section" aria-labelledby="packages-title">
        <div class="section-head">
          <div>
            <h2 id="packages-title">Curated Deals &amp; Packages</h2>
            <p class="section-subnote">Published packages across all active services</p>
          </div>
          <p>Packages pre-fill your route and guest counts cleanly. Live schedule suitability, exact vehicle selection, and staff confirmation govern every booking.</p>
        </div>

        <div class="catalog-toolbar">
          <div class="filter-chips" role="group" aria-label="Filter curated packages by service" data-package-filter-group>
            <button class="chip-btn" type="button" data-package-filter="all" aria-pressed="true">All</button>
            @foreach($services as $service)
              <button class="chip-btn" type="button" data-package-filter="{{ $service->value }}" aria-pressed="false">{{ $service->label() }}</button>
            @endforeach
          </div>
          <div class="catalog-meta-right">
            <p id="home-package-count" class="live-count" role="status" aria-live="polite" data-total-count="{{ $catalogDeals->count() }}">
              Showing {{ $catalogDeals->count() }} of {{ $catalogDeals->count() }} {{ \Illuminate\Support\Str::plural('package', $catalogDeals->count()) }}
            </p>
            <a class="text-link" href="{{ route('deals.index') }}">All Curated Deals &rsaquo;</a>
          </div>
        </div>

        <div id="home-package-grid" class="package-grid">
          @foreach($catalogDeals as $deal)
            @include('partials.package-card', ['deal' => $deal, 'headingTag' => 'h3'])
          @endforeach
        </div>

        @if(isset($fxBasis) && $fxBasis !== null)
          <p class="fx-note">
            Approximation rate basis: US$1 &approx; LKR {{ number_format((float) $fxBasis->rate, 2) }}
            @if(! empty($isStagingSynthetic))
              (Staging synthetic rate basis &bull; not live FX)
            @elseif(! empty($fxBasis->source_note))
              ({{ $fxBasis->source_note }})
            @endif
          </p>
        @endif
      </section>
    @endif

    @if($hasPromotions)
      <section id="promotions" class="section" aria-labelledby="offers-title">
        <div class="section-head">
          <div>
            <h2 id="offers-title">Featured Promotions</h2>
            <p class="section-subnote">Active non-stacking offers with explicit rules</p>
          </div>
          <p>Promotions never stack automatically. Each offer shows its exact adjustment, active Asia/Colombo window, and eligible packages.</p>
        </div>

        <div class="offer-field" data-reveal>
          @foreach($featuredPromotions as $promotion)
            @include('partials.promotion-card', ['promotion' => $promotion])
          @endforeach
        </div>
      </section>
    @endif

    <section id="destinations" class="section" aria-labelledby="destinations-title">
      <div class="section-head">
        <div>
          <h2 id="destinations-title">Explore Sri Lankan routes.</h2>
          <p class="section-subnote">Openly licensed Sri Lankan photography &bull; direct Ride destination prefill</p>
        </div>
        <p>Select any destination below to open Ride with your destination prefilled, ready for pickup origin, stopovers, and travel date selection.</p>
      </div>

      <div class="destination-grid" data-reveal>
        @foreach($destinations as $dest)
          <article class="destination-tile">
            <div class="destination-media">
              @if(! empty($dest['exists']) && ! empty($dest['image']))
                <picture>
                  @if(! empty($dest['avif_srcset']))
                    <source type="image/avif" srcset="{{ $dest['avif_srcset'] }}" sizes="(max-width: 767px) 100vw, 420px">
                  @endif
                  @if(! empty($dest['webp_srcset']))
                    <source type="image/webp" srcset="{{ $dest['webp_srcset'] }}" sizes="(max-width: 767px) 100vw, 420px">
                  @endif
                  <img
                    src="{{ $dest['image'] }}"
                    alt="{{ $dest['alt'] }}"
                    width="1200"
                    height="800"
                    loading="lazy"
                    decoding="async"
                  >
                </picture>
              @else
                <div class="deal-media-fallback"><span class="fallback-badge">{{ $dest['name'] }}</span></div>
              @endif
            </div>
            <div class="destination-tile-bar">
              <div>
                <h3>{{ $dest['name'] }}</h3>
                <p>{{ $dest['region'] }}</p>
              </div>
              <a class="button" href="{{ route('booking.ride', ['destination' => $dest['name']]) }}">Prefill Ride</a>
            </div>
          </article>
        @endforeach
      </div>
    </section>

    @if($hasFleet)
      <section id="fleet" class="section" aria-labelledby="fleet-title">
        <div class="section-head">
          <div>
            <h2 id="fleet-title">Exact verified fleet units.</h2>
            <p class="section-subnote">Browse real fleet specifications before checking travel-date availability</p>
          </div>
          <p>Spinellanka matches your trip to individual physical vehicles checked against schedule conflicts, maintenance windows, and turnaround buffers.</p>
        </div>

        <div class="fleet-directory-rows" data-reveal>
          @foreach($verifiedVehicles as $vehicle)
            @php
              $approvedPhoto = $vehicle->publicApprovedMedia->first();
              $isSynthVehicle = ! app()->isProduction() && $vehicle->isSyntheticStagingRecord();
            @endphp
            <article class="fleet-directory-row">
              <div class="vehicle-visual">
                @if($approvedPhoto)
                  <img
                    src="{{ $approvedPhoto->getUrl() }}"
                    alt="{{ $approvedPhoto->alt_text }}"
                    width="640"
                    height="320"
                    loading="lazy"
                    decoding="async"
                  >
                @else
                  <div class="deal-media-fallback">
                    <span class="fallback-badge">{{ $vehicle->vehicle_type->getLabel() }} &bull; Photo pending approval</span>
                  </div>
                @endif
              </div>
              <div class="vehicle-card-body">
                <div class="badge-row">
                  <span class="badge badge-service">{{ $vehicle->vehicle_type->getLabel() }}</span>
                </div>
                <h3>{{ $vehicle->public_name }}</h3>
                <ul class="vehicle-facts">
                  <li>{{ $vehicle->passenger_capacity }} passengers</li>
                  <li>{{ $vehicle->luggage_capacity }} luggage</li>
                  <li>{{ $vehicle->transmission->getLabel() }}</li>
                  <li>{{ $vehicle->has_ac ? 'Air conditioned' : 'Standard cabin' }}</li>
                </ul>
                <a class="button ghost" href="{{ route('fleet.show', $vehicle) }}">View unit details</a>
              </div>
            </article>
          @endforeach
        </div>

        <div class="show-more-wrap">
          <a class="button secondary" href="{{ route('fleet.index') }}">Explore full fleet directory</a>
        </div>
      </section>
    @endif

    @if($hasDrivers)
      <section id="chauffeurs" class="section" aria-labelledby="drivers-title">
        <div class="section-head">
          <div>
            <h2 id="drivers-title">Meet Our Chauffeurs</h2>
            <p class="section-subnote">Permanent chauffeurs tied to chauffeured fleet units</p>
          </div>
          <p>Chauffeured services assign the dedicated driver linked to your selected vehicle. Verified driver names and trust facts appear directly from our operations roster.</p>
        </div>

        <div class="driver-strip" data-reveal>
          @foreach($verifiedDrivers as $driver)
            @php
              $isSynthDriver = ! app()->isProduction() && $driver->isSyntheticStagingRecord();
              $initials = collect(explode(' ', trim((string) $driver->public_name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
            @endphp
            <article class="driver-row">
              <div class="driver-portrait">
                @php
                  $driverPortraitUrl = null;
                  if ($driver->portrait_path) {
                    if (str_starts_with($driver->portrait_path, 'images/') || str_starts_with($driver->portrait_path, '/images/')) {
                      $driverPortraitUrl = asset(ltrim($driver->portrait_path, '/'));
                    } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($driver->portrait_path)) {
                      $driverPortraitUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($driver->portrait_path);
                    }
                  }
                @endphp
                @if($driverPortraitUrl)
                  <img
                    src="{{ $driverPortraitUrl }}"
                    alt="{{ $driver->public_name }}"
                    width="88"
                    height="88"
                    loading="lazy"
                  >
                @else
                  <div class="driver-monogram" aria-hidden="true">{{ $initials !== '' ? $initials : 'SL' }}</div>
                @endif
              </div>
              <div class="driver-row-body">
                <div class="badge-row">
                  <span class="badge badge-service">Chauffeur</span>
                </div>
                <h3>{{ $driver->public_name }}</h3>
                @if(is_array($driver->public_trust_facts) && count($driver->public_trust_facts) > 0)
                  <ul class="fact-list">
                    @foreach(array_slice($driver->public_trust_facts, 0, 3) as $fact)
                      <li>{{ $fact }}</li>
                    @endforeach
                  </ul>
                @else
                  <p>Assigned to verified Spinellanka chauffeured vehicles.</p>
                @endif
              </div>
            </article>
          @endforeach
        </div>
      </section>
    @endif

    <section id="process" class="section" aria-labelledby="process-title">
      <div class="process-field" data-reveal>
        <div>
          <h2 id="process-title">How every request moves</h2>
          <p class="process-lead">Search availability first, hold one exact vehicle for 15 minutes, and await staff confirmation.</p>
          <details class="policy-disclosure">
            <summary>Booking &amp; confirmation policy</summary>
            <p class="policy-disclosure-body">All bookings require advance notice in Asia/Colombo time. Self-drive renters present original passport, licence, and IDP at handover. Every request remains pending until staff confirm via your private link.</p>
          </details>
        </div>
        <ol class="process-steps">
          <li>
            <strong>1. Search &amp; route</strong>
            <span>Set pickup, dates, passengers, and luggage in Sri Lanka time (Asia/Colombo).</span>
          </li>
          <li>
            <strong>2. Choose exact unit</strong>
            <span>Compare eligible physical vehicles with maintenance and turnaround checks.</span>
          </li>
          <li>
            <strong>3. Hold for 15 min</strong>
            <span>Reserve the chosen unit temporarily while entering details, or release anytime.</span>
          </li>
          <li>
            <strong>4. Staff confirm</strong>
            <span>Operations reviews your request and confirms via private tracking link.</span>
          </li>
        </ol>
      </div>
    </section>

    @include('partials.reviews-section', [
      'reviews' => $featuredReviews ?? collect(),
      'sectionTitle' => 'Traveler Experiences',
      'sectionIntro' => 'Feedback from verified Sri Lanka trips — clearly marked Sample in preview.',
    ])

    <section class="home-closing" aria-labelledby="closing-title" data-reveal>
      <div>
        <h2 id="closing-title">Start with the journey</h2>
        <p>Select your service above or check real vehicle availability for your travel dates.</p>
      </div>
      <div class="badge-row">
        <a class="button" href="#service-desk">Choose your service</a>
        <a class="button secondary" href="{{ route('how-it-works') }}">How requests work</a>
      </div>
    </section>
  </section>

</main>

@include('partials.package-dialog')
@endsection
