@extends('layouts.app')

@section('title', 'Destination Photography & Asset Credits — LankaRide')
@section('meta_description', 'Open-licence destination photography attributions and visual asset provenance for LankaRide public review pages.')

@section('content')
<main id="main-content" class="content-page">
  <div class="content-stage">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
      <a class="back-link" href="{{ route('booking.ride') }}">Ride</a> &rsaquo;
      <span aria-current="page">Asset &amp; Photography Credits</span>
    </nav>

    <header class="content-header">
      <span class="eyebrow">Provenance &amp; licensing</span>
      <h1 id="page-title" tabindex="-1">Destination photography &amp; asset credits</h1>
      <p class="lead">Every location photograph and editorial package illustration displayed on LankaRide is stored locally with verified open-licence attribution or clear illustrative status.</p>
    </header>

    <section class="card-section" aria-labelledby="destination-attributions-title">
      <h2 id="destination-attributions-title">Open-licence Sri Lanka destination &amp; route photography</h2>
      <ul class="credits-list">
        <li><strong>Colombo:</strong> "Arcade Independence Square, Colombo, Sri Lanka" by Anuradha Dullewe Wijeyeratne, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Negombo:</strong> "Boats near Negombo beach, Sri Lanka" by Indi Samarajiva, CC BY 2.0, via Wikimedia Commons.</li>
        <li><strong>Galle Fort:</strong> "Galle Fort, Sri Lanka" by Grayswoodsurrey, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Mirissa &amp; Weligama:</strong> "Mirissa Sri Lanka (29446442583)" by dronepicr, CC BY 2.0, via Wikimedia Commons.</li>
        <li><strong>Kandy:</strong> "Kandy Lake - Temple of the Tooth" by Dan arndt, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Sigiriya:</strong> "The Lion Rock, Sigiriya, Sri Lanka" by Shashi Shekhar, CC BY-SA 3.0, via Wikimedia Commons.</li>
        <li><strong>Ella Hill Country:</strong> "Ella, Sri Lanka, Mountains in clouds, Panorama" by Vyacheslav Argenberg, CC BY 4.0, via Wikimedia Commons.</li>
        <li><strong>Rent &amp; Southern Expressway:</strong> "Southern Expressway.jpg" by Sājidh Buhary, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Bandaranaike International Airport (CMB):</strong> "Bandaranaike International Airport (2).jpg" by ANKAN, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Colombo Departure Skyline:</strong> "A view of Colombo's skyline from the Lotus Tower.jpg" by Thilina Alagiyawanna, CC0 1.0 Public Domain Dedication, via Wikimedia Commons.</li>
        <li><strong>Galle Fort Lighthouse Coast:</strong> "GALLE FORT AND LIGHTHOUSE GALLE SRI LANKA JAN2013 (8510167078).jpg" by calflier001, CC BY-SA 2.0, via Wikimedia Commons.</li>
        <li><strong>Haputale Highlands:</strong> "Haputale, Sri Lanka, Tea plantations and trees.jpg" by Vyacheslav Argenberg, CC BY 4.0, via Wikimedia Commons.</li>
        <li><strong>Colombo Fort Roundabout:</strong> "Colombo Galle Face Roundabout.JPG" by Adbar, CC BY-SA 3.0, via Wikimedia Commons.</li>
        <li><strong>Mirissa Coconut Tree Hill:</strong> "Amazing Coconut Tree Hill.jpg" by Sachin Kaveesha Fernando, CC BY-SA 4.0, via Wikimedia Commons.</li>
        <li><strong>Sigiriya Lion Paws Terrace:</strong> "Lion Rock - Sigiriya, Sri Lanka.jpg" by TravelingOtter, CC BY-SA 2.0, via Wikimedia Commons.</li>
        <li><strong>Negombo Lagoon:</strong> "Negombo, Lagoon, 2025-08 CN-07.jpg" by Steffen Schmitz, CC BY-SA 4.0, via Wikimedia Commons.</li>
      </ul>
    </section>

    <section class="card-section" aria-labelledby="illustrative-media-title">
      <h2 id="illustrative-media-title">Generated &amp; operator editorial imagery</h2>
      <p>Locally stored LankaRide editorial scenes (coastal highway ride, boutique hotel portico luggage for departures, and Galle Face dusk promenade arrival) illustrate Sri Lankan routes and service categories only. Exact fleet units shown during live vehicle search use physical vehicle photography approved in Operations, or display an honest photo-pending placeholder until photographed.</p>
    </section>
  </div>
  @include('partials.footer')
</main>
@endsection

