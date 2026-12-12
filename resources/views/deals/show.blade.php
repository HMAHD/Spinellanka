@extends('layouts.app')

@section('title', "{$deal->title} — Spinellanka Travel Package")
@section('meta_description', e($deal->summary))

@section('content')
@php
  $dealPayload = is_array($deal->preset_payload) ? $deal->preset_payload : [];
  $detailSlotKey = is_string($dealPayload['media_slot'] ?? null) ? $dealPayload['media_slot'] : null;
  $detailSlotMedia = $detailSlotKey ? ($brandMedia[$detailSlotKey] ?? null) : null;
  $detailDefaultSlot = $brandMedia['deal.default_'.$deal->service_type->value] ?? null;
  $detailPictureSlot = null;

  if ($deal->isMediaApproved() && $deal->image_path) {
    $detailImage = asset(ltrim((string) $deal->image_path, '/'));
  } elseif (empty($deal->image_path) && is_array($detailSlotMedia) && ($detailSlotMedia['exists'] ?? false)) {
    $detailImage = $detailSlotMedia['url'];
    $detailPictureSlot = $detailSlotMedia;
  } elseif (empty($deal->image_path) && is_array($detailDefaultSlot) && ($detailDefaultSlot['exists'] ?? false)) {
    $detailImage = $detailDefaultSlot['url'];
    $detailPictureSlot = $detailDefaultSlot;
  } else {
    $detailImage = null;
  }
  $detailAlt = $deal->image_alt ?: ($detailPictureSlot['alt'] ?? $deal->title);
  $isDemoDeal = ! app()->isProduction() && $deal->isSyntheticStagingRecord();
  $isSampleDeal = $deal->isSampleUnverified();
  $activePromo = ($deal->promotion && $deal->promotion->isActive() && ! (app()->isProduction() && $deal->promotion->isSyntheticStagingRecord()))
    ? $deal->promotion
    : null;
@endphp

<main id="main-content" class="content-page deal-detail-page">
  <div class="content-stage">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
      <a class="back-link" href="{{ route('home') }}">Home</a> &rsaquo;
      <a href="{{ route('deals.index') }}">Deals</a> &rsaquo;
      <span aria-current="page">{{ $deal->title }}</span>
    </nav>

    <div class="deal-detail-layout">
      <article class="deal-main-article">
        <header class="deal-header">
          <div class="badge-row">
            <span class="badge badge-service">{{ $deal->service_type->label() }}</span>
            @if($deal->is_featured)
              <span class="badge badge-saving">Featured</span>
            @endif
            @if($activePromo)
              <span class="badge badge-saving">Promotion Included ({{ $activePromo->name }})</span>
            @endif
            @if($isDemoDeal)
              <span class="badge badge-demo">Demo</span>
            @endif
            @if($isSampleDeal)
              <span class="badge badge-sample">Sample</span>
            @endif
          </div>
          <h1 id="page-title" tabindex="-1">{{ $deal->title }}</h1>
          <p class="deal-summary">{{ $deal->summary }}</p>
        </header>

        @if($detailImage)
          <figure class="deal-featured-media">
            @if($detailPictureSlot)
              <picture>
                @if(! empty($detailPictureSlot['avif_srcset']))
                  <source type="image/avif" srcset="{{ $detailPictureSlot['avif_srcset'] }}" sizes="(min-width: 64rem) 62vw, 100vw">
                @endif
                @if(! empty($detailPictureSlot['webp_srcset']))
                  <source type="image/webp" srcset="{{ $detailPictureSlot['webp_srcset'] }}" sizes="(min-width: 64rem) 62vw, 100vw">
                @endif
                <img src="{{ $detailImage }}"
                     alt="{{ $detailAlt }}"
                     class="deal-full-image"
                     fetchpriority="high"
                     decoding="async"
                     width="{{ $detailPictureSlot['width'] ?? 1200 }}"
                     height="{{ $detailPictureSlot['height'] ?? 675 }}">
              </picture>
            @else
              <img src="{{ $detailImage }}"
                   alt="{{ $detailAlt }}"
                   class="deal-full-image"
                   fetchpriority="high"
                   decoding="async"
                   width="1200"
                   height="675">
            @endif
            @if($deal->isMediaApproved() && $deal->image_source)
              <figcaption class="media-caption">Photo: {{ $deal->image_source }}</figcaption>
            @elseif($detailSlotMedia && ($detailSlotMedia['exists'] ?? false))
              <figcaption class="media-caption">Illustrative service scene for Sri Lanka corridor review; exact fleet unit confirmed on availability search.</figcaption>
            @endif
          </figure>
        @endif

        <section class="deal-itinerary-section" aria-labelledby="itinerary-heading">
          <h2 id="itinerary-heading">Package Details &amp; Itinerary</h2>
          <div class="deal-description-body">
            {!! \Illuminate\Support\Str::markdown($deal->description_markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
          </div>
        </section>

        @if(!empty($deal->preset_payload))
          <section class="deal-inclusions-section" aria-labelledby="inclusions-heading">
            <h2 id="inclusions-heading">Preconfigured Route Parameters</h2>
            <dl class="deal-specs-grid">
              @if(!empty($deal->preset_payload['destination']) || !empty($deal->preset_payload['destination_text']))
                <div>
                  <dt>Destination</dt>
                  <dd>{{ $deal->preset_payload['destination'] ?? $deal->preset_payload['destination_text'] }}</dd>
                </div>
              @endif
              @if(!empty($deal->preset_payload['origin']) || !empty($deal->preset_payload['origin_text']))
                <div>
                  <dt>Departure Location</dt>
                  <dd>{{ $deal->preset_payload['origin'] ?? $deal->preset_payload['origin_text'] }}</dd>
                </div>
              @endif
              @if(!empty($deal->preset_payload['airport']))
                <div>
                  <dt>Airport Gateway</dt>
                  <dd>{{ $deal->preset_payload['airport'] }}</dd>
                </div>
              @endif
              @if(!empty($deal->preset_payload['duration_days']))
                <div>
                  <dt>Included Rental Duration</dt>
                  <dd>{{ $deal->preset_payload['duration_days'] }} Days</dd>
                </div>
              @endif
              @if(!empty($deal->preset_payload['passenger_count']))
                <div>
                  <dt>Recommended Capacity</dt>
                  <dd>Up to {{ $deal->preset_payload['passenger_count'] }} Passengers</dd>
                </div>
              @endif
            </dl>
          </section>
        @endif

        <section class="deal-commitments-section" aria-labelledby="commitments-heading">
          <h2 id="commitments-heading">Our Service Standards</h2>
          <ul class="commitments-list">
            <li><strong>Exact Vehicle Selection:</strong> You compare and request one exact physical vehicle, not a generic vehicle class.</li>
            <li><strong>Itemized Transparent Estimates:</strong> Server-resolved USD itemized estimates with approximate LKR basis when configured.</li>
            <li><strong>15-Minute Checkout Hold:</strong> Your selected vehicle is held temporarily while you submit traveller details, with explicit release anytime.</li>
            <li><strong>Flight Details Context:</strong> Flight numbers are recorded for staff coordination; no live automated flight radar tracking is assumed.</li>
          </ul>
        </section>
      </article>

      <aside class="deal-booking-sidebar">
        <div class="booking-preset-card">
          <h2 class="sidebar-title">Book This Package</h2>
          <p class="sidebar-desc">Select your intended travel date in Asia/Colombo time to proceed into our verified service desk with this preset loaded.</p>

          @if($errors->any())
            <div class="alert alert-error" role="alert">
              @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
              @endforeach
            </div>
          @endif

          <form action="{{ route('deals.book', $deal->slug) }}" method="POST" class="deal-booking-form" novalidate>
            @csrf

            <div class="form-group">
              <label for="travel_date">Travel Date <span class="required">*</span></label>
              <input type="date"
                     id="travel_date"
                     name="travel_date"
                     value="{{ old('travel_date', now('Asia/Colombo')->addDays(2)->format('Y-m-d')) }}"
                     min="{{ now('Asia/Colombo')->format('Y-m-d') }}"
                     required
                     class="form-input @error('travel_date') is-invalid @enderror">
              @error('travel_date')
                <span class="form-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="form-group">
              <label for="travel_time">Preferred Departure Time</label>
              <input type="time"
                     id="travel_time"
                     name="travel_time"
                     value="{{ old('travel_time', '10:00') }}"
                     class="form-input @error('travel_time') is-invalid @enderror">
              @error('travel_time')
                <span class="form-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="sidebar-summary-box">
              <div class="summary-line">
                <span>Service Type:</span>
                <strong>{{ $deal->service_type->label() }}</strong>
              </div>
              @if($activePromo)
                <div class="summary-line promo-highlight">
                  <span>Linked Promotion:</span>
                  <strong>{{ $activePromo->name }}</strong>
                </div>
              @endif
            </div>

            <button type="submit" class="button deal-book-submit">
              Check Available Vehicles &rsaquo;
            </button>

            <p class="sidebar-footnote">
              Every request stays pending until staff confirmation. Live availability, exact unit selection, and 15-minute checkout hold occur in the next step.
            </p>
          </form>
        </div>
      </aside>
    </div>
  </div>
</main>
@endsection
