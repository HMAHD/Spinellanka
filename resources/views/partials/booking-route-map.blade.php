@php
  /** @var string $mode */
  /** @var array<int, string> $steps */
  $mode = $mode ?? 'ride';
  $steps = $steps ?? [];
  $initialPoints = $initialPoints ?? [];
  $initialPreview = $initialPreview ?? null;
  $allowPreview = $allowPreview ?? false;
  $allowPinning = $allowPinning ?? false;
  $isActiveRide = $isActiveRide ?? false;
  $elementId = $elementId ?? ($mode === 'ride' ? 'ride-route-map' : 'booking-route-map-' . $mode);
  $itineraryListId = $elementId . '-itinerary';
  $canvasLabelId = $elementId . '-heading';

  $tileConfig = app(\App\Domain\Operations\Services\ProviderReadinessService::class)->resolveMapTileConfig();
  $tileUrl = $tileConfig['url'];
  $tileAttributionHtml = $tileConfig['attribution']
    ? strip_tags((string) $tileConfig['attribution'], '<a>')
    : null;

  $title = match ($mode) {
    'rent' => 'Handover & Return Locations',
    'airport_transfer' => 'Departure Corridor & Map',
    'airport_pickup' => 'Arrival Corridor & Map',
    'service' => 'Sri Lanka Coverage & Base Map',
    default => 'Journey Route Overview',
  };

  $subtitle = match ($mode) {
    'rent' => 'Calculated in continuous 24-hour blocks in Asia/Colombo time. Map shows fixed hub points only.',
    'airport_transfer' => 'Chauffeured departure corridor to your Sri Lankan international gateway in Asia/Colombo time.',
    'airport_pickup' => 'Chauffeured arrival corridor from Bandaranaike International Airport (CMB) in Asia/Colombo time.',
    'service' => 'Standard Sri Lanka coverage overview. Live vehicle search verifies route availability on travel dates.',
    default => 'Preview server-resolved route markers and connectors alongside your text itinerary.',
  };

  $mapConfig = [
    'mode' => $mode,
    'tileProvider' => $tileConfig['provider'],
    'tileUrl' => $tileUrl,
    'tileMaxZoom' => $tileConfig['max_zoom'],
    'searchUrl' => $allowPreview ? route('location.search') : null,
    'previewUrl' => $allowPreview ? route('route.preview') : null,
    'allowPreview' => $allowPreview,
    'allowPinning' => $allowPinning,
    'isActiveRide' => $isActiveRide,
    'initialPoints' => array_values($initialPoints),
    'initialPreview' => $initialPreview,
  ];
@endphp

<section
  id="{{ $elementId }}"
  class="map-stage route-map-stage @if($mode === 'service') is-service-overview @endif"
  aria-labelledby="{{ $canvasLabelId }}"
  data-booking-route-map
  data-map-config="{{ json_encode($mapConfig, JSON_THROW_ON_ERROR) }}"
  @if($mode === 'ride')
    data-ride-schematic
    data-origin="{{ $initialPoints[0]['label'] ?? '' }}"
    data-destination="{{ count($initialPoints) > 1 ? ($initialPoints[count($initialPoints) - 1]['label'] ?? '') : '' }}"
    data-has-return="{{ ! empty($hasReturn) ? '1' : '0' }}"
    data-active-ride="{{ $isActiveRide ? '1' : '0' }}"
    data-stops="{{ json_encode($stopsPayload ?? [], JSON_THROW_ON_ERROR) }}"
  @endif
>
  <div class="map-stage-head">
    <div class="map-stage-title-row">
      <h2 id="{{ $canvasLabelId }}">{{ $title }}</h2>
      <a class="map-skip-link" href="#{{ $itineraryListId }}">Skip map to itinerary</a>
    </div>
    <p>{{ $subtitle }}</p>
  </div>

  @if($allowPreview)
    <div class="route-map-toolbar">
      <button type="button" class="button ghost" data-route-preview-btn>
        Preview route on map
      </button>
      @if($allowPinning)
        <button type="button" class="button ghost" data-pin-cancel-btn hidden>
          Cancel map pin selection
        </button>
      @endif
    </div>
  @endif

  <p class="map-status-line" role="status" aria-live="polite" data-map-status>
    @if($tileUrl === null)
      Base map unavailable. Your full text itinerary remains usable below.
    @elseif(is_array($initialPreview) && ! empty($initialPreview['outbound']))
      {{ ! empty($initialPreview['approximate']) ? 'Approximate route preview (straight-line connectors only).' : 'Route geometry loaded from server preview.' }}
    @elseif($mode === 'service')
      Viewing Sri Lanka base map overview. Enter trip dates and route points on the booking page to resolve distances.
    @elseif($mode === 'rent')
      Showing fixed collection and return points only; self-drive routes are never inferred automatically.
    @else
      Interactive map ready. Text itinerary updates automatically even if map tiles are unavailable.
    @endif
  </p>

  <div class="route-map-canvas-wrap" data-map-canvas-wrap>
    @if($tileUrl !== null)
      <div
        class="route-map-canvas"
        data-map-canvas
        role="region"
        aria-label="{{ $title }} interactive canvas"
      ></div>
    @endif

    <div class="map-unavailable-fallback" data-map-unavailable @if($tileUrl !== null) hidden @endif>
      <strong>Base map unavailable</strong>
      <p>Map tiles are disabled or temporarily unreachable. Your typed locations, route stops, and vehicle search remain fully usable below.</p>
    </div>

    <noscript>
      <p class="map-noscript-note">JavaScript is disabled. All itinerary fields, stop controls, and vehicle searches work cleanly without the interactive map.</p>
    </noscript>
  </div>

  @if($isActiveRide)
    <div class="device-location-panel">
      <button
        type="button"
        class="button ghost"
        data-device-location-toggle
        aria-pressed="false"
      >Show my position</button>
      <p class="help-inline">
        Optional helper for Confirmed Rides: browser-local only in memory; coordinates are never transmitted, stored, or used to move the map viewport.
      </p>
      <p role="status" aria-live="polite" class="help-inline" data-device-location-status></p>
    </div>
  @endif

  <ol id="{{ $itineraryListId }}" class="route-text-itinerary route-itinerary-list" aria-label="Step-by-step route itinerary">
    @foreach($steps as $stepLabel)
      <li>{{ $stepLabel }}</li>
    @endforeach
  </ol>

  <div class="map-meta-footer">
    @if($tileUrl !== null && $tileAttributionHtml !== null)
      <p class="map-attribution">
        Map data &amp; tiles: {!! $tileAttributionHtml !!}
        @if($tileConfig['provider'] === 'osm_standard')
          &bull; Standard OpenStreetMap best-effort fallback (no SLA; not a routing authority).
        @endif
      </p>
    @endif
    <p class="map-privacy-note">
      When tile imagery loads, the tile host receives your browser IP, application origin (origin-only referrer — private paths and tokens are withheld), and viewed-area tile coordinates.
    </p>
  </div>
</section>
