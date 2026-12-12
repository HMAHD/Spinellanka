<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="text-scale" content="scale">
  <meta name="color-scheme" content="light">
  <meta name="theme-color" content="#0C1445">
  <meta name="robots" content="@yield('meta_robots', 'index, follow')">
  <meta name="referrer" content="@yield('referrer_policy', 'no-referrer')">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="description" content="@yield('meta_description', 'Advance-booking transport services for international travelers in Sri Lanka.')">

  @php
    $siteBrandName = $siteIdentity['name'] ?? config('app.name', 'Spinellanka');
    $headerLogo = $brandMedia['brand.logo_light'] ?? null;
    $faviconAsset = $brandMedia['brand.favicon'] ?? null;
    $faviconUrl = ($faviconAsset['exists'] ?? false) ? $faviconAsset['url'] : asset('favicon.svg');
    $faviconType = $faviconAsset['mime_type'] ?? 'image/svg+xml';
  @endphp
  <title>@yield('title', $siteBrandName)</title>
  <link rel="icon" type="{{ $faviconType }}" href="{{ $faviconUrl }}">

  <script>document.documentElement.classList.add('js')</script>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
  <a class="skip-link" href="#@yield('skip_target', 'page-title')">Skip to content</a>

  <div class="site-utility-bar">
    <div class="site-utility-inner">
      <span>Advance travel across Sri Lanka</span>
      <span>Sri Lanka time <time data-colombo-clock>UTC+05:30</time></span>
    </div>
  </div>

  @if(! app()->isProduction() && ($isStagingSynthetic ?? false))
    <div class="demo-ribbon" role="note" aria-label="Staging synthetic fixture notice">
      <div class="demo-ribbon-inner">
        <span><strong>Staging synthetic demo fixtures active</strong></span>
        <span>Advance bookings only · Asia/Colombo · production excludes synthetic fixtures automatically</span>
      </div>
    </div>
  @endif

  <header class="site-header" data-site-header>
    <div class="site-header-inner">
      <a class="brand" href="{{ route('home') }}" aria-label="{{ $siteBrandName }} home">
        @if(($headerLogo['exists'] ?? false) && ! empty($headerLogo['url']))
          <span class="brand-logo-wrap">
            <img
              class="brand-logo-light"
              src="{{ $headerLogo['url'] }}"
              width="{{ $headerLogo['width'] ?? 667 }}"
              height="{{ $headerLogo['height'] ?? 374 }}"
              alt="{{ $headerLogo['alt'] ?? $siteBrandName }}"
            >
          </span>
        @else
          <span class="brand-wordmark">{{ $siteBrandName }}</span>
        @endif
      </a>

      <nav class="site-nav" aria-label="Primary">
        <button
          class="menu-button"
          type="button"
          popovertarget="site-menu"
          popovertargetaction="toggle"
          aria-controls="site-menu"
          aria-expanded="false"
        >
          <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <path d="M2.5 5H15.5M2.5 9H15.5M2.5 13H15.5"/>
          </svg>
          <span>Menu</span>
        </button>

        @php
          $currentServiceParam = request()->route('service');
          $currentServiceSlug = $currentServiceParam instanceof \App\Domain\Booking\ServiceType
              ? $currentServiceParam->value
              : (is_string($currentServiceParam) ? $currentServiceParam : '');
          $isServiceActive = static fn (string $slug): bool =>
              (request()->routeIs('services.show') && $currentServiceSlug === $slug)
              || request()->routeIs('booking.'.str_replace('_', '-', $slug).'*');
        @endphp

        <ul id="site-menu" class="site-menu" popover="auto">
          <li>
            <a href="{{ route('services.show', ['service' => 'ride']) }}" @if($isServiceActive('ride')) aria-current="page" @endif>
              Ride
            </a>
          </li>
          <li>
            <a href="{{ route('services.show', ['service' => 'rent']) }}" @if($isServiceActive('rent')) aria-current="page" @endif>
              Rent
            </a>
          </li>
          <li>
            <a href="{{ route('services.show', ['service' => 'airport_transfer']) }}" @if($isServiceActive('airport_transfer')) aria-current="page" @endif>
              Airport Transfer
            </a>
          </li>
          <li>
            <a href="{{ route('services.show', ['service' => 'airport_pickup']) }}" @if($isServiceActive('airport_pickup')) aria-current="page" @endif>
              Airport Pickup
            </a>
          </li>
          <li>
            <a href="{{ route('deals.index') }}" @if(request()->routeIs('deals.*')) aria-current="page" @endif>
              Offers
            </a>
          </li>
          <li>
            <a href="{{ route('fleet.index') }}" @if(request()->routeIs('fleet.*')) aria-current="page" @endif>
              Our Fleet
            </a>
          </li>
        </ul>

        <div class="header-actions">
          @if(! empty($siteIdentity['whatsapp_url']))
            <a
              class="header-whatsapp-btn"
              href="{{ $siteIdentity['whatsapp_url'] }}"
              target="_blank"
              rel="noopener noreferrer"
              aria-label="Chat with Spinellanka on WhatsApp"
              data-header-whatsapp
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12.04 2C6.51 2 2.02 6.49 2.02 12.02c0 1.98.58 3.91 1.67 5.56L2 22l4.57-1.64a9.98 9.98 0 0 0 5.47 1.62h.01c5.52 0 10.01-4.49 10.01-10.02C22.06 6.49 17.57 2 12.04 2Zm5.84 14.17c-.24.68-1.42 1.3-1.97 1.38-.51.07-1.15.1-1.86-.12-.43-.14-.98-.32-1.69-.63-2.97-1.28-4.91-4.29-5.06-4.49-.15-.2-1.21-1.61-1.21-3.07 0-1.46.76-2.18 1.03-2.48.27-.3.59-.37.79-.37.2 0 .39.01.56.01.18 0 .42-.07.66.5.24.58.83 2.03.9 2.18.07.15.12.33.02.53-.1.2-.15.33-.3.51-.15.18-.31.4-.44.54-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.12.64-.07.18-.2.74-.86.94-1.16.2-.3.39-.25.66-.15.27.1 1.72.81 2.01.96.3.15.5.22.57.34.07.12.07.69-.17 1.37Z"/>
              </svg>
              <span class="header-whatsapp-label">WhatsApp</span>
            </a>
          @endif
          <a class="header-cta" href="@yield('header_cta_href', route('home').'#home-launcher')">Start request</a>
        </div>
      </nav>
    </div>
  </header>

  <nav class="mobile-service-bar" aria-label="Choose a service">
    <a href="{{ route('services.show', ['service' => 'ride']) }}" @if($isServiceActive('ride')) aria-current="page" @endif>Ride</a>
    <a href="{{ route('services.show', ['service' => 'rent']) }}" @if($isServiceActive('rent')) aria-current="page" @endif>Rent</a>
    <a href="{{ route('services.show', ['service' => 'airport_pickup']) }}" @if($isServiceActive('airport_pickup')) aria-current="page" @endif>Airport Pickup</a>
    <a href="{{ route('services.show', ['service' => 'airport_transfer']) }}" @if($isServiceActive('airport_transfer')) aria-current="page" @endif>Airport Transfer</a>
  </nav>

  @yield('content')
  @include('partials.footer')
  @include('partials.analytics-consent')
</body>
</html>
