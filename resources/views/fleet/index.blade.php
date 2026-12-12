@extends('layouts.app')

@section('title', 'Our Fleet — Spinellanka')
@section('meta_description', 'Explore our verified fleet of vehicles in Sri Lanka. Select an exact vehicle for Ride, Rent, Airport Transfer, or Airport Pickup.')

@section('content')
<main id="main-content" class="content-page">
  <div class="content-stage">
    <header class="content-hero" aria-labelledby="page-title">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a class="back-link" href="{{ route('home') }}">Home</a> &rsaquo;
        <span aria-current="page">Our Fleet</span>
      </nav>
      <h1 id="page-title" tabindex="-1">Our Fleet</h1>
      <p class="content-lead">Choose from our verified vehicles in Sri Lanka. Every booking is for the exact physical vehicle you select, checked against live schedule conflicts and maintenance buffers.</p>

      <dl class="intro-facts" aria-label="Fleet guarantees">
        <div>
          <dt>Exact Vehicle</dt>
          <dd>You select and ride in the exact vehicle chosen.</dd>
        </div>
        <div>
          <dt>Verified Records</dt>
          <dd>All specifications reflect confirmed vehicle records.</dd>
        </div>
      </dl>
    </header>

    <section class="fleet-section" aria-labelledby="fleet-list-title">
      <h2 id="fleet-list-title" class="visually-hidden">Available vehicles</h2>

      @if($vehicles->isNotEmpty())
        <div class="vehicle-grid">
          @foreach($vehicles as $vehicle)
            @php
              $isSynthVehicle = ! app()->isProduction() && $vehicle->isSyntheticStagingRecord();
            @endphp
            <article class="vehicle-card" data-reveal>
              <div class="vehicle-visual">
                @if($vehicle->publicApprovedMedia->isNotEmpty())
                  <img
                    src="{{ $vehicle->publicApprovedMedia->first()->getUrl() }}"
                    alt="{{ $vehicle->publicApprovedMedia->first()->alt_text }}"
                    loading="lazy"
                    width="640"
                    height="320"
                  >
                @else
                  <div class="deal-media-fallback">
                    <span class="fallback-badge">Approved photography pending</span>
                  </div>
                @endif
              </div>

              <div class="vehicle-card-body">
                <div class="badge-row">
                  <span class="badge badge-service">{{ $vehicle->vehicle_type->getLabel() }}</span>
                  @if($isSynthVehicle)
                    <span class="badge badge-demo">Demo</span>
                  @endif
                </div>

                <h3><a class="fleet-title-link" href="{{ route('fleet.show', $vehicle) }}">{{ $vehicle->public_name }}</a></h3>
                <p>{{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->year }}) &bull; {{ $vehicle->vehicle_type->getLabel() }}</p>

                <ul class="vehicle-facts">
                  <li>Up to {{ $vehicle->passenger_capacity }} passengers</li>
                  <li>{{ $vehicle->luggage_capacity }} bags</li>
                  <li>{{ $vehicle->transmission->getLabel() }}</li>
                  <li>{{ $vehicle->has_ac ? 'Air conditioning' : 'No A/C' }}</li>
                </ul>

                <div class="service-tags" role="list" aria-label="Eligible services for {{ $vehicle->public_name }}">
                  @foreach($vehicle->eligibleServiceLabels() as $serviceLabel)
                    <span class="badge badge-service" role="listitem">{{ $serviceLabel }}</span>
                  @endforeach
                </div>

                <div class="card-actions">
                  <a class="button ghost" href="{{ route('fleet.show', $vehicle) }}">View specifications</a>
                  <a class="button" href="{{ route('contact') }}">Inquire</a>
                </div>
              </div>
            </article>
          @endforeach
        </div>
      @else
        <div class="fleet-empty" role="status">
          <h2>Fleet verification in progress</h2>
          <p>Vehicle records are being verified with the operator. Exact selectable fleet details will appear here once verified.</p>
          <a class="button" href="{{ route('home') }}#service-desk">View available services</a>
        </div>
      @endif
    </section>
  </div>
</main>
@endsection
