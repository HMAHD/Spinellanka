@php
  /** @var \App\Models\Deal $deal */
  $headingTag = $headingTag ?? 'h3';
  $isServiceCard = $isServiceCard ?? false;
  $cardIndex = $cardIndex ?? 0;

  $payload = is_array($deal->preset_payload) ? $deal->preset_payload : [];
  $mediaSlotKey = is_string($payload['media_slot'] ?? null) ? $payload['media_slot'] : null;
  $slotMedia = $mediaSlotKey ? ($brandMedia[$mediaSlotKey] ?? null) : null;
  $dealDefaultSlot = $brandMedia['deal.default_'.$deal->service_type->value] ?? null;
  $activePictureSlot = null;

  if ($deal->isMediaApproved() && $deal->image_path) {
    $cardImg = asset(ltrim((string) $deal->image_path, '/'));
  } elseif (empty($deal->image_path) && is_array($slotMedia) && ($slotMedia['exists'] ?? false)) {
    $cardImg = $slotMedia['url'];
    $activePictureSlot = $slotMedia;
  } elseif (empty($deal->image_path) && is_array($dealDefaultSlot) && ($dealDefaultSlot['exists'] ?? false)) {
    $cardImg = $dealDefaultSlot['url'];
    $activePictureSlot = $dealDefaultSlot;
  } else {
    $cardImg = null;
  }

  $cardAlt = $deal->image_alt ?: ($activePictureSlot['alt'] ?? $deal->title);

  $isDemoDeal = ! app()->isProduction() && $deal->isSyntheticStagingRecord();
  $isSampleDeal = $deal->isSampleUnverified();
  $activePromo = ($deal->promotion && $deal->promotion->isActive() && ! (app()->isProduction() && $deal->promotion->isSyntheticStagingRecord()))
    ? $deal->promotion
    : null;

  $facts = [];
  if (! empty($payload['origin'])) {
    $facts[] = 'From ' . $payload['origin'];
  } elseif (! empty($payload['origin_text'])) {
    $facts[] = 'From ' . $payload['origin_text'];
  }
  if (! empty($payload['airport'])) {
    $facts[] = 'Airport: ' . $payload['airport'];
  }
  if (! empty($payload['destination'])) {
    $facts[] = 'To ' . $payload['destination'];
  } elseif (! empty($payload['destination_text'])) {
    $facts[] = 'To ' . $payload['destination_text'];
  }
  if (! empty($payload['duration_days'])) {
    $days = (int) $payload['duration_days'];
    $facts[] = $days . ' × 24h ' . ($days === 1 ? 'period' : 'periods');
  }
  if (! empty($payload['passenger_count'])) {
    $facts[] = (int) $payload['passenger_count'] . ' passengers';
  }
  if (! empty($payload['luggage_count'])) {
    $facts[] = (int) $payload['luggage_count'] . ' luggage';
  }
  $facts[] = $deal->service_type->includesDriver() ? 'Chauffeur included' : 'Self-drive';

  $prefillParams = array_filter([
    'origin' => $payload['origin'] ?? ($payload['origin_text'] ?? null),
    'destination' => $payload['destination'] ?? ($payload['destination_text'] ?? null),
    'airport' => $payload['airport'] ?? null,
  ]);
  $prefillUrl = route($deal->service_type->bookingRouteName(), $prefillParams);
  $dealUrl = route('deals.show', $deal->slug);

  $plainDesc = trim(strip_tags((string) $deal->description_markdown));
  $descParagraphs = array_values(array_filter(array_map('trim', preg_split('/\R+/', $plainDesc) ?: [])));

  $dialogPayload = [
    'title' => $deal->title,
    'serviceLabel' => $deal->service_type->label(),
    'driverLabel' => $deal->service_type->includesDriver() ? 'Chauffeur included' : 'Self-drive · original documents at handover',
    'isDemo' => $isDemoDeal,
    'promoLabel' => $activePromo?->name,
    'promoExplanation' => $activePromo?->explanation,
    'summary' => $deal->summary,
    'imageUrl' => $cardImg,
    'imageAlt' => $cardAlt,
    'facts' => $facts,
    'descriptionLines' => array_slice($descParagraphs, 0, 8),
    'dealUrl' => $dealUrl,
    'startUrl' => $prefillUrl,
  ];
@endphp

<article
  class="package-card"
  data-package-card
  data-service-filter="{{ $deal->service_type->value }}"
  @if($isServiceCard && $cardIndex >= 4) data-mobile-extra="true" @endif
  data-reveal
>
  <div class="package-card-media">
    @if($cardImg)
      @if($activePictureSlot)
        <picture>
          @if(! empty($activePictureSlot['avif_srcset']))
            <source type="image/avif" srcset="{{ $activePictureSlot['avif_srcset'] }}" sizes="(min-width: 72rem) 25vw, (min-width: 48rem) 50vw, 100vw">
          @endif
          @if(! empty($activePictureSlot['webp_srcset']))
            <source type="image/webp" srcset="{{ $activePictureSlot['webp_srcset'] }}" sizes="(min-width: 72rem) 25vw, (min-width: 48rem) 50vw, 100vw">
          @endif
          <img
            src="{{ $cardImg }}"
            alt="{{ $cardAlt }}"
            width="{{ $activePictureSlot['width'] ?? 640 }}"
            height="{{ $activePictureSlot['height'] ?? 360 }}"
            loading="lazy"
            decoding="async"
          >
        </picture>
      @else
        <img
          src="{{ $cardImg }}"
          alt="{{ $cardAlt }}"
          width="640"
          height="360"
          loading="lazy"
          decoding="async"
        >
      @endif
    @else
      <div class="deal-media-fallback">
        <span class="fallback-badge">{{ $deal->service_type->label() }}</span>
      </div>
    @endif
  </div>

  <div class="package-card-body">
    <div class="badge-row">
      <span class="badge badge-service">{{ $deal->service_type->label() }}</span>
      @if($activePromo)
        <span class="badge badge-saving">{{ $activePromo->name }}</span>
      @endif
      @if($isSampleDeal)
        <span class="badge badge-sample" title="Unverified starter template — verify in Operations before treating as live offer copy">Sample</span>
      @endif
    </div>

    <{{ $headingTag }} class="package-card-title">{{ $deal->title }}</{{ $headingTag }}>

    @if(isset($airportCounts[$deal->service_type->value]))
      @php($fleet = $airportCounts[$deal->service_type->value])
      <div class="airport-occupancy">
        @if($fleet['total'])
          <span>{{ $fleet['booked'] }} / {{ $fleet['total'] }} vehicles booked today (Sri Lanka)</span>
          <progress aria-label="{{ $deal->service_type->label() }} vehicles booked today in Sri Lanka"
                    value="{{ $fleet['booked'] }}" max="{{ $fleet['total'] }}"></progress>
        @else
          No eligible vehicles today
        @endif
      </div>
    @endif

    <p class="package-summary">{{ $deal->summary }}</p>

    @if(count($facts) > 0)
      <ul class="fact-list">
        @foreach(array_slice($facts, 0, 4) as $fact)
          <li>{{ $fact }}</li>
        @endforeach
      </ul>
    @endif

    <div class="package-quote-note">
      @if($activePromo)
        <p class="price-lkr">Linked promotion: {{ $activePromo->explanation }}</p>
      @else
        <p class="price-lkr">Exact vehicle pricing verified on travel-date search.</p>
      @endif
    </div>

    <div class="card-actions">
      <a
        class="button ghost"
        href="{{ $dealUrl }}"
        data-package-details-link
        data-package-payload="{{ json_encode($dialogPayload, JSON_THROW_ON_ERROR) }}"
      >Details</a>
      <a class="button" href="{{ $prefillUrl }}">Check Available Vehicles</a>
    </div>
  </div>
</article>
