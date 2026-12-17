@extends('layouts.app')

@section('title', 'Curated Travel Deals & Packages — LankaRide')
@section('meta_description', 'Browse preconfigured chauffeured and self-drive travel packages across Sri Lanka. Honest rates, exact vehicle selection, and verified itineraries.')

@section('content')
<main id="main-content" class="content-page">
  <div class="content-stage">
    <header class="content-hero" aria-labelledby="page-title">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a class="back-link" href="{{ route('booking.ride') }}">Ride</a> &rsaquo;
        <span aria-current="page">Deals</span>
      </nav>
      <h1 id="page-title" tabindex="-1">Curated Travel Deals</h1>
      <p class="content-lead">Preconfigured travel packages across Sri Lanka. Select a service, destination, or active promotion to inspect exact inclusions and begin with live verified availability.</p>

      <form method="GET" action="{{ route('deals.index') }}" class="deals-filter-bar" role="search" aria-label="Filter deals">
        <div class="deals-filter-pills" role="navigation" aria-label="Filter by service">
          <a href="{{ route('deals.index', array_filter(['destination' => $destination, 'promotion' => $selectedPromotion?->id])) }}"
             class="chip-btn"
             aria-pressed="{{ $selectedService === null ? 'true' : 'false' }}">
            All Packages
          </a>
          @foreach($services as $service)
            <a href="{{ route('deals.index', array_filter(['service' => $service->value, 'destination' => $destination, 'promotion' => $selectedPromotion?->id])) }}"
               class="chip-btn"
               aria-pressed="{{ $selectedService === $service ? 'true' : 'false' }}">
              {{ $service->label() }}
            </a>
          @endforeach
        </div>

        <div class="deals-search-box">
          @if($selectedService)
            <input type="hidden" name="service" value="{{ $selectedService->value }}">
          @endif
          @if($selectedPromotion)
            <input type="hidden" name="promotion" value="{{ $selectedPromotion->id }}">
          @endif
          <label for="destination-search" class="visually-hidden">Search destination</label>
          <input type="search"
                 id="destination-search"
                 name="destination"
                 value="{{ $destination ?? '' }}"
                 placeholder="Search destination (e.g. Galle, Kandy, Ella)..."
                 class="search-input"
                 autocomplete="off">
          <button type="submit" class="button">Search</button>
          @if($destination)
            <a href="{{ route('deals.index', array_filter(['service' => $selectedService?->value, 'promotion' => $selectedPromotion?->id])) }}" class="clear-search-link">Clear</a>
          @endif
        </div>
      </form>
    </header>

    @if(isset($selectedPromotion) && $selectedPromotion !== null)
      <div class="promo-filter-banner" role="status" aria-live="polite">
        <div>
          <strong>Filtering by promotion:</strong> {{ $selectedPromotion->name }}
          @if($selectedPromotion->explanation)
            <span class="help-inline"> &mdash; {{ $selectedPromotion->explanation }}</span>
          @endif
        </div>
        <a class="button ghost" href="{{ route('deals.index', array_filter(['service' => $selectedService?->value, 'destination' => $destination])) }}">
          Clear promotion filter
        </a>
      </div>
    @endif

    <section class="deals-catalog-section" aria-labelledby="deals-heading">
      <div class="catalog-toolbar">
        <h2 id="deals-heading">Available Packages</h2>
        <p class="live-count" role="status" aria-live="polite">
          Showing {{ $deals->count() }} {{ \Illuminate\Support\Str::plural('package', $deals->count()) }}
        </p>
      </div>

      @if($deals->isNotEmpty())
        <div class="package-grid is-service-grid">
          @foreach($deals as $deal)
            @include('partials.package-card', ['deal' => $deal, 'headingTag' => 'h3'])
          @endforeach
        </div>
      @else
        <div class="deals-empty-state">
          <h3>No packages found</h3>
          <p>No published travel packages match your current search or promotion filter. You can configure a custom trip directly through any of our four services.</p>
          <div class="badge-row">
            <a href="{{ route('deals.index') }}" class="button ghost">View All Packages</a>
            <a href="{{ route('booking.ride') }}#service-desk" class="button">Browse All Services</a>
          </div>
        </div>
      @endif
    </section>

    @if(isset($activePromotions) && $activePromotions->isNotEmpty() && empty($selectedPromotion))
      <section class="section" aria-labelledby="deals-promotions-title">
        <div class="section-head">
          <div>
            <h2 id="deals-promotions-title">Active Promotions</h2>
            <p class="section-kicker-note">Select any promotion to filter eligible packages</p>
          </div>
        </div>
        <div class="offer-field">
          @foreach($activePromotions as $promotion)
            @include('partials.promotion-card', ['promotion' => $promotion])
          @endforeach
        </div>
      </section>
    @endif
  </div>
</main>

@include('partials.package-dialog')
@endsection
