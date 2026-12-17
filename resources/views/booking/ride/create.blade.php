@extends('layouts.app')

@section('title', 'Book a Ride — LankaRide')
@section('meta_description', 'Book a chauffeured point-to-point journey or multi-stop ride across Sri Lanka with exact-vehicle selection and transparent pricing.')
@section('referrer_policy', 'origin')

@section('content')
<main id="main-content" class="booking-page">
  <div class="booking-container">
    <div class="booking-header">
      <nav class="booking-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('booking.ride') }}">Ride</a> &rsaquo;
        <a href="{{ route('services.show', ['service' => 'ride']) }}">Chauffeured Ride</a> &rsaquo;
        <span aria-current="page">Book</span>
      </nav>
      <h1 id="page-title">Chauffeured Ride Reservation</h1>
      <p class="booking-subtitle">Point-to-point transfers and custom multi-stop itineraries across Sri Lanka with dedicated, verified professional chauffeurs.</p>

      <ol class="booking-steps" aria-label="Booking progress">
        <li class="step active" aria-current="step"><span class="step-num">1</span> <span class="step-title">Route &amp; Timing</span></li>
        <li class="step"><span class="step-num">2</span> <span class="step-title">Select Vehicle</span></li>
        <li class="step"><span class="step-num">3</span> <span class="step-title">Traveler Details</span></li>
        <li class="step"><span class="step-num">4</span> <span class="step-title">Review</span></li>
      </ol>
    </div>

    @if(session('error'))
      <div class="alert alert-error" role="alert">
        {{ session('error') }}
      </div>
    @endif

    @if($errors->any())
      <div class="alert alert-error" role="alert">
        <strong>Please check the following itinerary or entry details:</strong>
        <div class="alert-error-list" style="margin-top: 0.5rem;">
          @foreach($errors->all() as $error)
            <div class="alert-error-item">&bull; {{ $error }}</div>
          @endforeach
        </div>
        <p class="error-support-note" style="margin-top: 0.5rem; font-size: 0.875rem;">Need assistance or have a complex custom itinerary? Please <a href="{{ route('contact') }}" style="text-decoration: underline;">contact our operations desk</a>.</p>
      </div>
    @endif

    @php
      // Extract stops from draft (No-JS actions), session criteria, or old input
      $stopsList = old('stops', $draft['stops'] ?? (
          $criteria && !empty($criteria->stops) 
              ? array_map(fn($s) => [
                  'location_text' => $s->locationText,
                  'waiting_minutes' => $s->plannedWaitingMinutes,
                  'latitude' => $s->latitude,
                  'longitude' => $s->longitude,
                ], $criteria->stops)
              : []
      ));
      if (!is_array($stopsList)) {
          $stopsList = [];
      }
      $hasReturnOld = old('has_return', isset($draft['has_return']) ? (bool) $draft['has_return'] : ($criteria?->hasReturn ?? false));
      $pickupDateVal = old('pickup_date', $draft['pickup_date'] ?? ($criteria?->pickupTime?->format('Y-m-d') ?? now('Asia/Colombo')->addDays(1)->format('Y-m-d')));
      $pickupTimeVal = old('pickup_time', $draft['pickup_time'] ?? ($criteria?->pickupTime?->format('H:i') ?? '09:00'));
      $originVal = old('origin_text', $draft['origin_text'] ?? ($criteria?->originText ?? ''));
      $originPlaceIdVal = old('origin_place_id', $draft['origin_place_id'] ?? '');
      $originLatVal = old('origin_latitude', $draft['origin_latitude'] ?? ($criteria?->originLat ?? ''));
      $originLngVal = old('origin_longitude', $draft['origin_longitude'] ?? ($criteria?->originLng ?? ''));
      $destVal = old('destination_text', $draft['destination_text'] ?? ($criteria?->destinationText ?? ''));
      $destPlaceIdVal = old('destination_place_id', $draft['destination_place_id'] ?? '');
      $destLatVal = old('destination_latitude', $draft['destination_latitude'] ?? ($criteria?->destinationLat ?? ''));
      $destLngVal = old('destination_longitude', $draft['destination_longitude'] ?? ($criteria?->destinationLng ?? ''));
      $passCountVal = old('passenger_count', $draft['passenger_count'] ?? ($criteria?->passengerCount ?? 2));
      $luggageCountVal = old('luggage_count', $draft['luggage_count'] ?? ($criteria?->luggageCount ?? 2));
      $returnDateVal = old('return_date', $draft['return_date'] ?? ($criteria?->returnPickupTime?->format('Y-m-d') ?? now('Asia/Colombo')->addDays(1)->format('Y-m-d')));
      $returnTimeVal = old('return_time', $draft['return_time'] ?? ($criteria?->returnPickupTime?->format('H:i') ?? '16:00'));
      $notesVal = old('notes', $draft['notes'] ?? ($criteria?->specialInstructions ?? ''));
    @endphp

    <div class="booking-content-grid">
      <div class="booking-form-card">
        <form action="{{ route('booking.ride.search') }}" method="POST" id="ride-booking-form" class="booking-form" novalidate>
          @csrf

          <!-- Screen-Reader Reorder Announcement Live Region -->
          <div id="reorder-status" role="status" aria-live="polite" class="sr-only"></div>

          <!-- Section: Journey Origin & Final Destination -->
          <fieldset class="form-section">
            <legend class="section-title">Pickup Origin &amp; Destination</legend>
            <p class="section-desc">Specify where your chauffeured journey begins and your final destination. Applicable expressway routing is detailed after vehicle search.</p>

            <div class="form-group">
              <label for="origin_text">Pickup Origin / Hotel Address <span class="required">*</span></label>
              <div class="sl-autocomplete-wrap">
                <input type="text" id="origin_text" name="origin_text" value="{{ $originVal }}" placeholder="e.g. Cinnamon Grand, Colombo 03" required autocomplete="street-address" enterkeyhint="next" class="form-input @error('origin_text') is-invalid @enderror" aria-describedby="origin-hint">
                <input type="hidden" id="origin_place_id" name="origin_place_id" value="{{ $originPlaceIdVal }}">
                <input type="hidden" id="origin_latitude" name="origin_latitude" value="{{ $originLatVal }}">
                <input type="hidden" id="origin_longitude" name="origin_longitude" value="{{ $originLngVal }}">
              </div>
              <div class="point-pin-actions">
                <button type="button" class="button ghost pin-btn" data-pin-trigger="origin">Set pin on map</button>
                <button type="button" class="button ghost pin-btn" data-pin-clear="origin" @if($originLatVal === '' || $originLatVal === null) hidden @endif>Clear pin</button>
              </div>
              <small id="origin-hint" class="form-hint">Enter hotel name, landmark, or street address. Chauffeur arrives 15 minutes before scheduled pickup.</small>
              @error('origin_text') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <!-- Dynamic Stops Builder (Progressive Enhancement) -->
            <div class="stops-builder-container" id="stops-builder-section" style="margin: 1.5rem 0; padding-block: 1rem;">
              <div class="stops-builder-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                  <h2 style="font-size: 1rem; font-weight: 600; margin: 0; color: var(--navy, #0c1445);">
                    En-Route Stops (Optional, Max 10)
                  </h2>
                  <small style="color: var(--muted, #475569);">Add sightseeing stops, meal breaks, or intermediate passenger pickups.</small>
                </div>
                <button type="submit" name="action" value="add_stop" id="add-stop-btn" class="secondary-button" style="padding: 0.4rem 0.85rem; font-size: 0.875rem;" {{ count($stopsList) >= 10 ? 'disabled' : '' }}>
                  + Add Intermediate Stop
                </button>
              </div>

              <div id="stops-container" class="stops-list" role="list" aria-label="Intermediate stops list">
                @forelse($stopsList as $idx => $stop)
                  <div class="stop-row" data-index="{{ $idx }}" role="listitem" style="display: flex; gap: 0.75rem; align-items: flex-start; margin-bottom: 0.75rem; padding: 0.75rem; background: var(--color-surface, #ffffff); border: 1px solid var(--color-border, #e2e8f0); border-radius: 6px; flex-wrap: wrap;">
                    <span class="stop-badge" aria-label="Stop {{ $idx + 1 }}" style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 50%; background: var(--cloud-step, #f8fafc); color: var(--navy, #0c1445); font-weight: 700; font-size: 0.8rem; flex-shrink: 0; margin-top: 0.25rem;">
                      {{ $idx + 1 }}
                    </span>

                    <div class="stop-loc-wrap sl-autocomplete-wrap">
                      <label for="stop_loc_{{ $idx }}" class="sr-only">Stop {{ $idx + 1 }} Location</label>
                      <input type="text" id="stop_loc_{{ $idx }}" name="stops[{{ $idx }}][location_text]" value="{{ $stop['location_text'] ?? '' }}" placeholder="Stop address or landmark (e.g. Bentota Beach)" class="form-input" required>
                      <input type="hidden" name="stops[{{ $idx }}][place_id]" value="{{ $stop['place_id'] ?? '' }}">
                      <input type="hidden" name="stops[{{ $idx }}][latitude]" value="{{ $stop['latitude'] ?? '' }}">
                      <input type="hidden" name="stops[{{ $idx }}][longitude]" value="{{ $stop['longitude'] ?? '' }}">
                    </div>

                    <div class="stop-wait-wrap">
                      <label for="stop_wait_{{ $idx }}" class="sr-only">Stop {{ $idx + 1 }} Waiting Duration</label>
                      <select id="stop_wait_{{ $idx }}" name="stops[{{ $idx }}][waiting_minutes]" class="form-input">
                        <option value="0" {{ ($stop['waiting_minutes'] ?? 0) == 0 ? 'selected' : '' }}>No waiting (Drop/Pickup)</option>
                        <option value="15" {{ ($stop['waiting_minutes'] ?? 0) == 15 ? 'selected' : '' }}>15 min</option>
                        <option value="30" {{ ($stop['waiting_minutes'] ?? 0) == 30 ? 'selected' : '' }}>30 min</option>
                        <option value="60" {{ ($stop['waiting_minutes'] ?? 0) == 60 ? 'selected' : '' }}>1 hour</option>
                        <option value="90" {{ ($stop['waiting_minutes'] ?? 0) == 90 ? 'selected' : '' }}>1.5 hours</option>
                        <option value="120" {{ ($stop['waiting_minutes'] ?? 0) == 120 ? 'selected' : '' }}>2 hours</option>
                        <option value="180" {{ ($stop['waiting_minutes'] ?? 0) == 180 ? 'selected' : '' }}>3 hours</option>
                        <option value="240" {{ ($stop['waiting_minutes'] ?? 0) == 240 ? 'selected' : '' }}>4 hours</option>
                        <option value="300" {{ ($stop['waiting_minutes'] ?? 0) == 300 ? 'selected' : '' }}>5 hours (Max)</option>
                      </select>
                    </div>

                    <!-- Accessible Reorder & Removal Controls -->
                    <div class="stop-actions" style="display: flex; gap: 0.35rem; align-items: center;">
                      <button type="submit" formnovalidate name="action" value="move_up_{{ $idx }}" class="icon-button stop-move-up js-move-up" aria-label="Move stop {{ $idx + 1 }} up" {{ $idx === 0 ? 'disabled' : '' }}>
                        &uarr;
                      </button>
                      <button type="submit" formnovalidate name="action" value="move_down_{{ $idx }}" class="icon-button stop-move-down js-move-down" aria-label="Move stop {{ $idx + 1 }} down" {{ $idx === count($stopsList) - 1 ? 'disabled' : '' }}>
                        &darr;
                      </button>
                      <button type="button" class="icon-button pin-btn" data-pin-trigger="stop" aria-label="Pin stop {{ $idx + 1 }} on map">
                        Pin
                      </button>
                      <button type="button" class="icon-button pin-btn" data-pin-clear="stop" aria-label="Clear stop {{ $idx + 1 }} pin" @if(empty($stop['latitude'])) hidden @endif>
                        Clr
                      </button>
                      <button type="submit" formnovalidate name="action" value="remove_stop_{{ $idx }}" class="icon-button stop-remove js-remove" aria-label="Remove stop {{ $idx + 1 }}">
                        &times;
                      </button>
                    </div>
                  </div>
                @empty
                  <p id="no-stops-msg" style="margin: 0; font-size: 0.875rem; color: var(--color-text-secondary, #64748b); font-style: italic;">
                    Direct journey selected (no intermediate stops). Click "+ Add Intermediate Stop" if you wish to pause along the route.
                  </p>
                @endforelse
              </div>

              <small style="display: block; margin-top: 0.75rem; font-size: 0.875rem; color: var(--muted, #475569);">
                * Cumulative waiting across all stops is capped at 480 minutes (8 hours). Chauffeur stays with vehicle.
              </small>
            </div>

            <div class="form-group">
              <label for="destination_text">Final Destination / Drop-off Address <span class="required">*</span></label>
              <div class="sl-autocomplete-wrap">
                <input type="text" id="destination_text" name="destination_text" value="{{ $destVal }}" placeholder="e.g. Amangalla, Galle Fort or Sigiriya Village Hotel" required autocomplete="street-address" enterkeyhint="next" class="form-input @error('destination_text') is-invalid @enderror" aria-describedby="dest-hint">
                <input type="hidden" id="destination_place_id" name="destination_place_id" value="{{ $destPlaceIdVal }}">
                <input type="hidden" id="destination_latitude" name="destination_latitude" value="{{ $destLatVal }}">
                <input type="hidden" id="destination_longitude" name="destination_longitude" value="{{ $destLngVal }}">
              </div>
              <div class="point-pin-actions">
                <button type="button" class="button ghost pin-btn" data-pin-trigger="destination">Set pin on map</button>
                <button type="button" class="button ghost pin-btn" data-pin-clear="destination" @if($destLatVal === '' || $destLatVal === null) hidden @endif>Clear pin</button>
              </div>
              <small id="dest-hint" class="form-hint">Final drop-off point where outbound journey concludes.</small>
              @error('destination_text') <span class="form-error">{{ $message }}</span> @enderror
            </div>
          </fieldset>

          <!-- Section: Schedule & Party Size -->
          <fieldset class="form-section">
            <legend class="section-title">Schedule &amp; Party Size</legend>
            <p class="section-desc">Advance booking requires at least 6 hours notice before scheduled pickup.</p>

            <div class="form-row">
              <div class="form-group">
                <label for="pickup_date">Pickup Date <span class="required">*</span></label>
                <input type="date" id="pickup_date" name="pickup_date" value="{{ $pickupDateVal }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" required class="form-input @error('pickup_date') is-invalid @enderror">
                @error('pickup_date') <span class="form-error">{{ $message }}</span> @enderror
              </div>

              <div class="form-group">
                <label for="pickup_time">Pickup Time (Sri Lanka Time) <span class="required">*</span></label>
                <input type="time" id="pickup_time" name="pickup_time" value="{{ $pickupTimeVal }}" required class="form-input @error('pickup_time') is-invalid @enderror" aria-describedby="pickup-time-hint">
                <small id="pickup-time-hint" class="form-hint">Time chauffeur should arrive at origin (Asia/Colombo / UTC+05:30).</small>
                @error('pickup_time') <span class="form-error">{{ $message }}</span> @enderror
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="passenger_count">Passengers (Adults &amp; Children) <span class="required">*</span></label>
                <input type="number" id="passenger_count" name="passenger_count" value="{{ $passCountVal }}" min="1" max="10" required class="form-input @error('passenger_count') is-invalid @enderror">
                <small class="form-hint">Seats required in vehicle.</small>
                @error('passenger_count') <span class="form-error">{{ $message }}</span> @enderror
              </div>

              <div class="form-group">
                <label for="luggage_count">Luggage / Suitcases <span class="required">*</span></label>
                <input type="number" id="luggage_count" name="luggage_count" value="{{ $luggageCountVal }}" min="0" max="10" required class="form-input @error('luggage_count') is-invalid @enderror">
                <small class="form-hint">Standard 20kg check-in suitcases.</small>
                @error('luggage_count') <span class="form-error">{{ $message }}</span> @enderror
              </div>
            </div>
          </fieldset>

          <!-- Section: Optional Separately Timed Return Leg -->
          <fieldset class="form-section">
            <legend class="section-title">Return Journey (Optional)</legend>
            <p class="section-desc">Lock the exact same vehicle and dedicated permanent driver for a scheduled return leg.</p>

            <div class="form-checkbox-group" style="margin-bottom: 1rem;">
              <input type="hidden" name="has_return" value="0">
              <label class="checkbox-label">
                <input type="checkbox" id="has_return" name="has_return" value="1" {{ $hasReturnOld ? 'checked' : '' }} onchange="document.getElementById('return-leg-fields').style.display = this.checked ? 'block' : 'none'">
                <span><strong>Schedule a return journey</strong> (Outbound destination back to origin)</span>
              </label>
            </div>

            <div id="return-leg-fields" style="{{ $hasReturnOld ? 'display: block;' : 'display: none;' }}; padding: 1rem; background: var(--color-surface-sunken, #f8fafc); border: 1px solid var(--color-border, #e2e8f0); border-radius: 8px;">
              <div class="form-row">
                <div class="form-group">
                  <label for="return_date">Return Pickup Date <span class="required">*</span></label>
                  <input type="date" id="return_date" name="return_date" value="{{ $returnDateVal }}" min="{{ now('Asia/Colombo')->format('Y-m-d') }}" class="form-input @error('return_date') is-invalid @enderror">
                  @error('return_date') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                  <label for="return_time">Return Pickup Time <span class="required">*</span></label>
                  <input type="time" id="return_time" name="return_time" value="{{ $returnTimeVal }}" class="form-input @error('return_time') is-invalid @enderror" aria-describedby="return-time-hint">
                  <small id="return-time-hint" class="form-hint">Must be at least 60 minutes after outbound arrival + planned waiting.</small>
                  @error('return_time') <span class="form-error">{{ $message }}</span> @enderror
                </div>
              </div>
              <p style="margin: 0.5rem 0 0; font-size: 0.8rem; color: var(--color-text-secondary, #64748b);">
                * Same-vehicle policy: Outbound and return legs are locked together atomically. The vehicle is not reserved for between-leg touring unless continuous waiting is booked.
              </p>
            </div>
          </fieldset>

          <!-- Section: Special Instructions & Notes -->
          <fieldset class="form-section">
            <legend class="section-title">Special Notes &amp; Requests</legend>
            <div class="form-group">
              <label for="notes">Itinerary Notes or Chauffeur Instructions (Optional)</label>
              <textarea id="notes" name="notes" rows="3" class="form-input" placeholder="e.g. Child seat requested, excess surfboard baggage, preference for coastal expressway.">{{ $notesVal }}</textarea>
            </div>
          </fieldset>

          <div class="form-actions" style="margin-top: 1.5rem;">
            <button type="submit" name="action" value="search" class="primary-button submit-btn">
              Check available vehicles &rarr;
            </button>
          </div>
        </form>
      </div>

      <!-- Sidebar: Schematic Route Map, Policy & Inclusions -->
      <aside class="booking-sidebar">
        @php
          $rideSteps = ['Pickup: ' . ($originVal !== '' ? $originVal : 'Pickup origin')];
          $rideInitialPoints = [
            [
              'label' => $originVal !== '' ? $originVal : 'Pickup origin',
              'place_id' => $originPlaceIdVal !== '' ? $originPlaceIdVal : null,
              'latitude' => is_numeric($originLatVal) ? (float) $originLatVal : null,
              'longitude' => is_numeric($originLngVal) ? (float) $originLngVal : null,
            ],
          ];
          foreach ($stopsList as $idx => $s) {
            $locText = trim((string) ($s['location_text'] ?? ''));
            $waitMin = (int) ($s['waiting_minutes'] ?? 0);
            $rideSteps[] = 'Stop ' . ($idx + 1) . ': ' . ($locText !== '' ? $locText : 'En-route stop') . ($waitMin > 0 ? " ({$waitMin} min wait)" : '');
            $rideInitialPoints[] = [
              'label' => $locText !== '' ? $locText : 'Stop ' . ($idx + 1),
              'place_id' => ! empty($s['place_id']) ? (string) $s['place_id'] : null,
              'latitude' => isset($s['latitude']) && is_numeric($s['latitude']) ? (float) $s['latitude'] : null,
              'longitude' => isset($s['longitude']) && is_numeric($s['longitude']) ? (float) $s['longitude'] : null,
            ];
          }
          $rideSteps[] = 'Drop-off: ' . ($destVal !== '' ? $destVal : 'Final destination');
          $rideInitialPoints[] = [
            'label' => $destVal !== '' ? $destVal : 'Final destination',
            'place_id' => $destPlaceIdVal !== '' ? $destPlaceIdVal : null,
            'latitude' => is_numeric($destLatVal) ? (float) $destLatVal : null,
            'longitude' => is_numeric($destLngVal) ? (float) $destLngVal : null,
          ];
          if ($hasReturnOld) {
            $rideSteps[] = 'Return leg included';
          }
        @endphp
        @include('partials.booking-route-map', [
          'mode' => 'ride',
          'elementId' => 'ride-route-map',
          'allowPreview' => true,
          'allowPinning' => true,
          'hasReturn' => (bool) $hasReturnOld,
          'steps' => $rideSteps,
          'initialPoints' => $rideInitialPoints,
          'initialPreview' => $criteria?->routeMapData,
        ])

        <div class="sidebar-card">
          <h2 class="sidebar-title">What is Included</h2>
          <ul class="policy-list">
            <li><strong>Exact Vehicle:</strong> You select the exact unit (make, model, license plate) with verified luggage capacity.</li>
            <li><strong>Dedicated Chauffeur:</strong> English-speaking permanent chauffeur vetted by LankaRide operations.</li>
            <li><strong>Route Coordination:</strong> Expressway routing preference and itemized charges are confirmed during availability review.</li>
            <li><strong>Grace Period:</strong> 45-minute courtesy waiting at pickup origin before no-show fee applies.</li>
            <li><strong>Route Policy:</strong> {{ config('booking.ride.route_change_policy') }}</li>
            <li><strong>Transparent Pricing:</strong> Immediate itemized estimate or seamless Custom Quote review for non-standard routes.</li>
          </ul>
        </div>

        <div class="sidebar-card" style="margin-top: 1.25rem;">
          <h2 class="sidebar-title">Exclusions Notice</h2>
          <p style="font-size: 0.875rem; color: var(--color-text-secondary, #64748b); line-height: 1.5; margin: 0;">
            Site entrance tickets (e.g. Sigiriya, National Parks), passenger meal costs, and commercial location parking fees are payable directly on-site by travelers.
          </p>
        </div>
      </aside>
    </div>
  </div>
</main>
@endsection

