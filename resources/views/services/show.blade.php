@extends('layouts.app')

@section('title', $service->label().' — LankaRide')
@section('meta_description', $service->summary())
@section('referrer_policy', 'origin')

@section('content')
@php
  $serviceMediaSlot = $brandMedia['service.'.$service->value] ?? null;
  $artSrc = ($serviceMediaSlot['exists'] ?? false) ? $serviceMediaSlot['url'] : ($brandMedia['hero.home']['url'] ?? asset('images/hero-transport.webp'));
  $artAlt = $serviceMediaSlot['alt'] ?? ($service->label() . ' service in Sri Lanka');
  $bookUrl = route($service->bookingRouteName());
  $bookLabel = match ($service) {
    \App\Domain\Booking\ServiceType::AirportPickup => 'Book Airport Pickup',
    \App\Domain\Booking\ServiceType::AirportTransfer => 'Book Airport Transfer',
    \App\Domain\Booking\ServiceType::Ride => 'Book a Ride',
    \App\Domain\Booking\ServiceType::Rent => 'Rent a Vehicle',
  };
  $hasDeals = isset($serviceDeals) && $serviceDeals->isNotEmpty();
  $hasPromos = isset($servicePromotions) && $servicePromotions->isNotEmpty();
  $extraPackageCount = $hasDeals ? max(0, $serviceDeals->count() - 4) : 0;
  $defaultDateSoon = now('Asia/Colombo')->addDays(2)->format('Y-m-d');
  $defaultReturnSoon = now('Asia/Colombo')->addDays(5)->format('Y-m-d');
@endphp

<main id="main-content">
  <section class="surface" aria-labelledby="page-title">
    <div class="surface-banner">
      <figure class="surface-banner-bg">
        @if($artSrc)
          <picture>
            @if(! empty($serviceMediaSlot['avif_srcset']))
              <source type="image/avif" srcset="{{ $serviceMediaSlot['avif_srcset'] }}" sizes="100vw">
            @endif
            @if(! empty($serviceMediaSlot['webp_srcset']))
              <source type="image/webp" srcset="{{ $serviceMediaSlot['webp_srcset'] }}" sizes="100vw">
            @endif
            <img
              src="{{ $artSrc }}"
              alt="{{ $artAlt }}"
              width="1280"
              height="640"
              fetchpriority="high"
              decoding="async"
            >
          </picture>
        @endif
        <div class="surface-banner-scrim" aria-hidden="true"></div>
      </figure>

      <div class="surface-banner-content">
        <div>
          <a class="back-link back-link-on-dark" href="{{ route('booking.ride') }}#service-desk">&larr; All services</a>
          <h1 id="page-title" tabindex="-1">{{ $service->label() }}</h1>
          <p class="surface-banner-lead">{{ $service->summary() }}</p>
        </div>

        <div class="surface-hero-meta" aria-label="Service category">
          <span class="status-pill-dark">{{ $service->includesDriver() ? 'Chauffeur included' : 'Self-drive · no chauffeur' }}</span>
        </div>

        <div class="badge-row">
          <a class="button" href="#service-planner">{{ $bookLabel }} &rsaquo;</a>
          <a class="button ghost" href="{{ route('deals.index', ['service' => $service->value]) }}">Browse {{ $service->label() }} packages</a>
        </div>
      </div>
    </div>

    <section id="service-planner" class="section" aria-labelledby="service-planner-title">
      @if($service === \App\Domain\Booking\ServiceType::Ride)
        <div class="section-head">
          <div>
            <span class="eyebrow">Step 1 &middot; Plan route</span>
            <h2 id="service-planner-title">{{ $bookLabel }}</h2>
          </div>
          <p>Enter pickup, optional stops, destination, and schedule in Sri Lanka time (Asia/Colombo) to inspect real vehicle availability.</p>
        </div>

        <form action="{{ route('booking.ride.search') }}" method="POST" id="ride-booking-form" class="ride-service-workspace" novalidate>
          @csrf
          <div id="reorder-status" role="status" aria-live="polite" class="sr-only"></div>

          <div class="ride-planner-inputs card-surface">
            <fieldset class="form-section compact-fieldset">
              <legend class="section-title">Pickup &amp; Destination</legend>

              <div class="form-group">
                <label for="origin_text">Pickup Origin <span class="required">*</span></label>
                <div class="sl-autocomplete-wrap">
                  <input type="text" id="origin_text" name="origin_text" value="{{ old('origin_text') }}" placeholder="e.g. Cinnamon Grand, Colombo 03" required autocomplete="street-address" enterkeyhint="next" class="form-input">
                  <input type="hidden" id="origin_place_id" name="origin_place_id" value="{{ old('origin_place_id') }}">
                  <input type="hidden" id="origin_latitude" name="origin_latitude" value="{{ old('origin_latitude') }}">
                  <input type="hidden" id="origin_longitude" name="origin_longitude" value="{{ old('origin_longitude') }}">
                </div>
                <div class="point-pin-actions">
                  <button type="button" class="button ghost pin-btn" data-pin-trigger="origin">Set pin on map</button>
                  <button type="button" class="button ghost pin-btn" data-pin-clear="origin" hidden>Clear pin</button>
                </div>
              </div>

              <div class="stops-builder-container" id="stops-builder-section">
                <div class="stops-builder-header">
                  <span class="stops-heading">En-Route Stops (Optional, max 10)</span>
                  <button type="submit" name="action" value="add_stop" id="add-stop-btn" class="secondary-button">+ Add stop</button>
                </div>
                <div id="stops-container" class="stops-list" role="list" aria-label="Intermediate stops list">
                  <p id="no-stops-msg" class="help-inline">Direct journey selected. Add a stop if pausing along the way.</p>
                </div>
              </div>

              <div class="form-group">
                <label for="destination_text">Final Destination <span class="required">*</span></label>
                <div class="sl-autocomplete-wrap">
                  <input type="text" id="destination_text" name="destination_text" value="{{ old('destination_text') }}" placeholder="e.g. Galle Fort or Kandy Temple" required autocomplete="street-address" enterkeyhint="next" class="form-input">
                  <input type="hidden" id="destination_place_id" name="destination_place_id" value="{{ old('destination_place_id') }}">
                  <input type="hidden" id="destination_latitude" name="destination_latitude" value="{{ old('destination_latitude') }}">
                  <input type="hidden" id="destination_longitude" name="destination_longitude" value="{{ old('destination_longitude') }}">
                </div>
                <div class="point-pin-actions">
                  <button type="button" class="button ghost pin-btn" data-pin-trigger="destination">Set pin on map</button>
                  <button type="button" class="button ghost pin-btn" data-pin-clear="destination" hidden>Clear pin</button>
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section compact-fieldset">
              <legend class="section-title">Date, Time &amp; Party</legend>

              <div class="form-row">
                <div class="form-group">
                  <label for="pickup_date">Pickup Date <span class="required">*</span></label>
                  <input type="date" id="pickup_date" name="pickup_date" value="{{ old('pickup_date', now('Asia/Colombo')->addDays(1)->format('Y-m-d')) }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input">
                </div>
                <div class="form-group">
                  <label for="pickup_time">Pickup Time (Sri Lanka) <span class="required">*</span></label>
                  <input type="time" id="pickup_time" name="pickup_time" value="{{ old('pickup_time', '09:00') }}" required class="form-input">
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="passenger_count">Passengers <span class="required">*</span></label>
                  <input type="number" id="passenger_count" name="passenger_count" value="{{ old('passenger_count', 2) }}" min="1" max="10" required class="form-input">
                </div>
                <div class="form-group">
                  <label for="luggage_count">Suitcases <span class="required">*</span></label>
                  <input type="number" id="luggage_count" name="luggage_count" value="{{ old('luggage_count', 2) }}" min="0" max="10" required class="form-input">
                </div>
              </div>
            </fieldset>

            <div class="ride-planner-actions">
              <button type="submit" name="action" value="search" class="button submit-btn">
                Check Available Vehicles
              </button>
              <p class="help-inline">Exact physical vehicles, suitability checks, and USD/LKR estimates load next.</p>
            </div>
          </div>

          <aside class="ride-planner-map" aria-label="Interactive Ride route planner map">
            @include('partials.booking-route-map', [
              'mode' => 'ride',
              'elementId' => 'ride-route-map',
              'allowPreview' => true,
              'allowPinning' => true,
              'initialPoints' => [],
              'steps' => [
                'Pickup: Enter pickup origin',
                'Drop-off: Enter final destination',
              ],
            ])
          </aside>
        </form>

      @elseif($service === \App\Domain\Booking\ServiceType::Rent)
        <div class="section-head">
          <div>
            <span class="eyebrow">Step 1 &middot; Check hire window</span>
            <h2 id="service-planner-title">{{ $bookLabel }}</h2>
          </div>
          <p>Select collection hub and 24-hour dates first, then inspect verified self-drive vehicles available for your window.</p>
        </div>

        <form method="GET" action="{{ route('booking.rent') }}" class="service-prefill-panel card-surface">
          <div class="service-prefill-grid">
            <div class="form-group">
              <label for="rent_pickup_location_type">Collection hub <span class="required">*</span></label>
              <select id="rent_pickup_location_type" name="pickup_location_type" class="form-input" required>
                <option value="office">Colombo 03 Head Office (Free handover)</option>
                <option value="airport">CMB Airport Katunayake (Free)</option>
                <option value="hotel">Colombo District Hotel Delivery</option>
              </select>
            </div>
            <div class="form-group">
              <label for="rent_pickup_date">Pickup Date <span class="required">*</span></label>
              <input type="date" id="rent_pickup_date" name="pickup_date" value="{{ $defaultDateSoon }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input">
            </div>
            <div class="form-group">
              <label for="rent_pickup_time">Pickup Time <span class="required">*</span></label>
              <input type="time" id="rent_pickup_time" name="pickup_time" value="10:00" required class="form-input">
            </div>
            <div class="form-group">
              <label for="rent_return_date">Return Date <span class="required">*</span></label>
              <input type="date" id="rent_return_date" name="return_date" value="{{ $defaultReturnSoon }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input">
            </div>
            <div class="form-group">
              <label for="rent_return_time">Return Time <span class="required">*</span></label>
              <input type="time" id="rent_return_time" name="return_time" value="10:00" required class="form-input">
            </div>
            <div class="form-group">
              <label for="rent_passengers">Passengers</label>
              <input type="number" id="rent_passengers" name="passenger_count" value="2" min="1" max="10" class="form-input">
            </div>
            <div class="form-group">
              <label for="rent_luggage">Suitcases</label>
              <input type="number" id="rent_luggage" name="luggage_count" value="2" min="0" max="10" class="form-input">
            </div>
          </div>

          <div class="service-prefill-footer">
            <p class="service-prefill-note">
              <strong>Self-drive:</strong> No chauffeur included; original licence, passport, and IDP checked at handover.
            </p>
            <button type="submit" class="button">Check Available Vehicles</button>
          </div>
        </form>

      @elseif($service === \App\Domain\Booking\ServiceType::AirportTransfer)
        <div class="section-head">
          <div>
            <span class="eyebrow">Step 1 &middot; Departure details</span>
            <h2 id="service-planner-title">{{ $bookLabel }}</h2>
          </div>
          <p>Choose your departure airport, hotel pickup, flight date, and party size to review available vehicles.</p>
        </div>

        <form method="GET" action="{{ route('booking.airport-transfer') }}" class="service-prefill-panel card-surface">
          <div class="service-prefill-grid">
            <div class="form-group">
              <label for="at_airport">Departure Airport <span class="required">*</span></label>
              <select id="at_airport" name="airport" class="form-input" required>
                <option value="CMB">CMB — Bandaranaike Intl (Colombo)</option>
                <option value="HRI">HRI — Mattala Rajapaksa</option>
                <option value="JAF">JAF — Jaffna International</option>
              </select>
            </div>
            <div class="form-group">
              <label for="at_origin">Pickup Hotel or Address <span class="required">*</span></label>
              <input type="text" id="at_origin" name="origin" placeholder="e.g. Galle Fort Heritage Villa" autocomplete="street-address" required class="form-input">
            </div>
            <div class="form-group">
              <label for="at_date">Departure Date <span class="required">*</span></label>
              <input type="date" id="at_date" name="date" value="{{ $defaultDateSoon }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input">
            </div>
            <div class="form-group">
              <label for="at_time">Flight Departure Time <span class="required">*</span></label>
              <input type="time" id="at_time" name="departure_time" value="18:00" required class="form-input">
            </div>
            <div class="form-group">
              <label for="at_passengers">Passengers</label>
              <input type="number" id="at_passengers" name="passenger_count" value="2" min="1" max="10" class="form-input">
            </div>
            <div class="form-group">
              <label for="at_luggage">Suitcases</label>
              <input type="number" id="at_luggage" name="luggage_count" value="2" min="0" max="10" class="form-input">
            </div>
          </div>

          <div class="service-prefill-footer">
            <p class="service-prefill-note">Pickup buffers follow Asia/Colombo time once your flight number is added at checkout.</p>
            <button type="submit" class="button">Check Available Vehicles</button>
          </div>
        </form>

      @else
        <div class="section-head">
          <div>
            <span class="eyebrow">Step 1 &middot; Arrival details</span>
            <h2 id="service-planner-title">{{ $bookLabel }}</h2>
          </div>
          <p>Enter your arrival gateway, hotel drop-off, date, and luggage count to check available vehicles.</p>
        </div>

        <form method="GET" action="{{ route('booking.airport-pickup') }}" class="service-prefill-panel card-surface">
          <div class="service-prefill-grid">
            <div class="form-group">
              <label for="ap_airport">Arrival Airport <span class="required">*</span></label>
              <select id="ap_airport" name="airport" class="form-input" required>
                <option value="CMB">CMB — Bandaranaike Intl (Colombo)</option>
                <option value="HRI">HRI — Mattala Rajapaksa</option>
                <option value="JAF">JAF — Jaffna International</option>
              </select>
            </div>
            <div class="form-group">
              <label for="ap_destination">Drop-off Hotel or City <span class="required">*</span></label>
              <input type="text" id="ap_destination" name="destination" placeholder="e.g. Cinnamon Grand, Colombo" autocomplete="street-address" required class="form-input">
            </div>
            <div class="form-group">
              <label for="ap_date">Arrival Date <span class="required">*</span></label>
              <input type="date" id="ap_date" name="date" value="{{ $defaultDateSoon }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input">
            </div>
            <div class="form-group">
              <label for="ap_time">Arrival Time (Sri Lanka) <span class="required">*</span></label>
              <input type="time" id="ap_time" name="arrival_time" value="14:30" required class="form-input">
            </div>
            <div class="form-group">
              <label for="ap_passengers">Passengers</label>
              <input type="number" id="ap_passengers" name="passenger_count" value="2" min="1" max="10" class="form-input">
            </div>
            <div class="form-group">
              <label for="ap_luggage">Suitcases</label>
              <input type="number" id="ap_luggage" name="luggage_count" value="2" min="0" max="10" class="form-input">
            </div>
          </div>

          <div class="service-prefill-footer">
            <p class="service-prefill-note">Flight numbers guide staff coordination on arrival (no live flight-radar claims).</p>
            <button type="submit" class="button">Check Available Vehicles</button>
          </div>
        </form>
      @endif
    </section>

    @if($hasDeals)
      <section class="section" aria-labelledby="service-deals-title">
        <div class="section-head">
          <div>
            <h2 id="service-deals-title">Packages for {{ $service->label() }}</h2>
            <p class="section-subnote">Preconfigured {{ $service->label() }} itineraries &bull; live vehicle check after search</p>
          </div>
          <p class="section-lead">Select a preconfigured itinerary to prefill route details cleanly before checking live vehicle availability.</p>
        </div>

        <div id="service-package-grid" class="package-grid is-service-grid" @if($extraPackageCount > 0) data-mobile-expandable @endif>
          @foreach($serviceDeals as $deal)
            @include('partials.package-card', [
              'deal' => $deal,
              'headingTag' => 'h3',
              'isServiceCard' => true,
              'cardIndex' => $loop->index,
            ])
          @endforeach
        </div>

        @if($extraPackageCount > 0)
          <div class="show-more-wrap" data-mobile-expand-wrap hidden>
            <button type="button" class="button ghost" data-mobile-expand-btn aria-expanded="false" aria-controls="service-package-grid">
              Show {{ $extraPackageCount }} more {{ \Illuminate\Support\Str::plural('package', $extraPackageCount) }}
            </button>
          </div>
          <p class="visually-hidden" role="status" aria-live="polite" data-mobile-expand-live></p>
        @endif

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

    @if($hasPromos)
      <section class="section" aria-labelledby="service-promos-title">
        <div class="section-head">
          <div>
            <h2 id="service-promos-title">Active {{ $service->label() }} Promotions</h2>
            <p class="section-subnote">Up to 2 non-stacking service promotions</p>
          </div>
          <p class="section-lead">Inspect applicable windows and view eligible preconfigured packages directly.</p>
        </div>

        <div class="offer-field">
          @foreach($servicePromotions as $promotion)
            @include('partials.promotion-card', ['promotion' => $promotion])
          @endforeach
        </div>
      </section>
    @endif

    @include('partials.reviews-section', [
      'reviews' => $serviceReviews ?? collect(),
      'sectionTitle' => $service->label() . ' Traveler Reviews',
      'sectionIntro' => 'Feedback verified for ' . $service->label() . ' bookings — shown with Sample labels in staging.',
      'headingId' => 'service-reviews-title',
      'serviceContextLabel' => $service->label(),
    ])

    @if($service !== \App\Domain\Booking\ServiceType::Ride)
      @php
        $serviceLandingPoints = match ($service) {
          \App\Domain\Booking\ServiceType::AirportPickup,
          \App\Domain\Booking\ServiceType::AirportTransfer => [
            [
              'label' => 'Bandaranaike International Airport (CMB)',
              'place_id' => 'cmb_airport',
              'latitude' => 7.1808,
              'longitude' => 79.8841,
            ],
          ],
          \App\Domain\Booking\ServiceType::Rent => [
            [
              'label' => 'LankaRide Head Office, Colombo 03',
              'place_id' => null,
              'latitude' => 6.9129,
              'longitude' => 79.8507,
            ],
            [
              'label' => 'Bandaranaike International Airport (CMB)',
              'place_id' => 'cmb_airport',
              'latitude' => 7.1808,
              'longitude' => 79.8841,
            ],
          ],
        };
        $serviceLandingSteps = match ($service) {
          \App\Domain\Booking\ServiceType::AirportPickup => ['Arrival gateway: Bandaranaike International Airport (CMB)', 'Chauffeured onward transfer entered on booking form'],
          \App\Domain\Booking\ServiceType::AirportTransfer => ['Departure pickup address entered on booking form', 'Departure terminal: Bandaranaike International Airport (CMB)'],
          \App\Domain\Booking\ServiceType::Rent => ['Self-drive collection & return hubs: Colombo 03 or CMB Airport', 'No inferred driving itinerary; continuous 24h periods'],
        };
      @endphp
      <section class="section" aria-label="{{ $service->label() }} coverage map">
        @include('partials.booking-route-map', [
          'mode' => 'service',
          'elementId' => 'service-route-map-' . $service->value,
          'allowPreview' => false,
          'allowPinning' => false,
          'initialPoints' => $serviceLandingPoints,
          'steps' => $serviceLandingSteps,
        ])
      </section>
    @endif

    <section class="section" aria-labelledby="request-status-title">
      <div class="process-field compact-process-field">
        <div>
          <h2 id="request-status-title">{{ $service->label() }} booking rules</h2>
          <p class="process-lead">Requests lock one exact vehicle for 15 minutes and stay pending until staff confirm.</p>
          <details class="policy-disclosure">
            <summary>Full {{ $service->label() }} terms</summary>
            <p class="policy-disclosure-body">{{ $service->includesDriver() ? "Includes the vehicle's assigned chauffeur." : 'Self-drive hire runs in continuous 24-hour periods; original passport, licence, and IDP are checked at handover.' }} Advance notice, turnaround buffers, and checkout times use Asia/Colombo authority, and requests stay pending until staff confirmation.</p>
          </details>
        </div>
        <ol class="process-steps">
          <li>
            <strong>Mode</strong>
            <span>{{ $service->includesDriver() ? 'Assigned chauffeur included' : 'Self-drive (no chauffeur)' }}</span>
          </li>
          <li>
            <strong>Schedule</strong>
            <span>Advance-only · Asia/Colombo</span>
          </li>
          <li>
            <strong>Checkout hold</strong>
            <span>15-min lock, releasable anytime</span>
          </li>
          <li>
            <strong>Confirmation</strong>
            <span>Pending until staff confirmation.</span>
          </li>
        </ol>
      </div>
    </section>

    <section class="section" aria-labelledby="other-services-title">
      <div class="section-head">
        <div>
          <h2 id="other-services-title">Other LankaRide services</h2>
          <p class="section-subnote">Explore another advance transport mode</p>
        </div>
      </div>

      <div class="other-services-rows">
        @foreach($services as $otherService)
          @continue($otherService === $service)
          @php
            $otherLabel = match ($otherService) {
              \App\Domain\Booking\ServiceType::Ride => 'Book a Ride',
              \App\Domain\Booking\ServiceType::Rent => 'Rent a Vehicle',
              \App\Domain\Booking\ServiceType::AirportTransfer => 'Book Airport Transfer',
              \App\Domain\Booking\ServiceType::AirportPickup => 'Book Airport Pickup',
            };
          @endphp
          <article class="other-service-row">
            <div class="other-service-copy">
              <div class="badge-row">
                <span class="badge badge-service">{{ $otherService->includesDriver() ? 'Chauffeur included' : 'Self-drive' }}</span>
              </div>
              <h3>{{ $otherService->label() }}</h3>
              <p>{{ $otherService->summary() }}</p>
            </div>
            <a class="button ghost" href="{{ route('services.show', ['service' => $otherService->value]) }}">{{ $otherLabel }}</a>
          </article>
        @endforeach
      </div>
    </section>
  </section>

</main>

@include('partials.package-dialog')
@endsection
