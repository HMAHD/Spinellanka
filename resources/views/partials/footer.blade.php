@php
  $siteBrandName = $siteIdentity['name'] ?? config('app.name', 'Spinellanka');
  $footerLogo = $brandMedia['brand.footer_logo'] ?? null;
  $contactChannels = $siteIdentity['contact'] ?? [];
  $registrations = $siteIdentity['registrations'] ?? [];
  $sltdaReg = $registrations['sltda'] ?? 'SLTDA/SQA/PRO/TA/01174';
  $companyReg = $registrations['company'] ?? 'PV00302197';
@endphp
<footer class="site-footer">
  <div class="site-footer-inner">
    <div class="footer-lead">
      <a class="footer-brand" href="{{ route('home') }}" aria-label="{{ $siteBrandName }} home">
        @if(($footerLogo['exists'] ?? false) && ! empty($footerLogo['url']))
          <img
            class="brand-logo-dark"
            src="{{ $footerLogo['url'] }}"
            width="{{ $footerLogo['width'] ?? 376 }}"
            height="{{ $footerLogo['height'] ?? 82 }}"
            alt="{{ $footerLogo['alt'] ?? $siteBrandName }}"
            decoding="async"
          >
        @else
          <span class="brand-wordmark">{{ $siteBrandName }}</span>
        @endif
      </a>
      <p>{{ $siteIdentity['tagline'] ?? 'Advance transport desk for Sri Lanka.' }} Select your exact vehicle, inspect itemized estimates up front, and confirm every request with our operations team.</p>
      @if(! empty($contactChannels['whatsapp']) || ! empty($contactChannels['email']) || ! empty($contactChannels['phone']))
        <p class="footer-contact-line">
          @if(! empty($contactChannels['whatsapp']))<span>WhatsApp: {{ $contactChannels['whatsapp'] }}</span>@endif
          @if(! empty($contactChannels['phone']))<span> &bull; Tel: {{ $contactChannels['phone'] }}</span>@endif
          @if(! empty($contactChannels['email']))<span> &bull; {{ $contactChannels['email'] }}</span>@endif
        </p>
      @endif

      <ul class="footer-assurances" aria-label="Service principles">
        <li>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path d="M8 1.5L13.5 3.7V7.8C13.5 11.1 11.2 13.7 8 14.5C4.8 13.7 2.5 11.1 2.5 7.8V3.7L8 1.5Z"/>
            <path d="M5.7 8.1L7.3 9.7L10.5 6.4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Exact vehicle selection</span>
        </li>
        <li>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="8" cy="8" r="6"/>
            <path d="M8 4.8V8L10.3 9.4" stroke-linecap="round"/>
          </svg>
          <span>Asia/Colombo schedule authority</span>
        </li>
        <li>
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <rect x="2.2" y="3.2" width="11.6" height="9.6" rx="2"/>
            <path d="M5 7H11M5 9.6H9" stroke-linecap="round"/>
          </svg>
          <span>Pending until staff confirmation</span>
        </li>
      </ul>
    </div>

    <div class="footer-directory">
      <nav aria-labelledby="footer-services-title">
        <h2 id="footer-services-title">Services</h2>
        <ul>
          <li><a href="{{ route('services.show', ['service' => 'ride']) }}">Ride</a></li>
          <li><a href="{{ route('services.show', ['service' => 'rent']) }}">Rent</a></li>
          <li><a href="{{ route('services.show', ['service' => 'airport_transfer']) }}">Airport Transfer</a></li>
          <li><a href="{{ route('services.show', ['service' => 'airport_pickup']) }}">Airport Pickup</a></li>
        </ul>
      </nav>

      <nav aria-labelledby="footer-deals-title">
        <h2 id="footer-deals-title">Offers &amp; Packages</h2>
        <ul>
          <li><a href="{{ route('deals.index') }}">All Packages</a></li>
          <li><a href="{{ route('deals.index', ['service' => 'ride']) }}">Ride Packages</a></li>
          <li><a href="{{ route('deals.index', ['service' => 'rent']) }}">Self-Drive Deals</a></li>
          <li><a href="{{ route('deals.index', ['service' => 'airport_transfer']) }}">Transfer Packages</a></li>
          <li><a href="{{ route('deals.index', ['service' => 'airport_pickup']) }}">Pickup Packages</a></li>
        </ul>
      </nav>

      <nav aria-labelledby="footer-company-title">
        <h2 id="footer-company-title">Plan &amp; Support</h2>
        <ul>
          <li><a href="{{ route('fleet.index') }}">Our Fleet</a></li>
          <li><a href="{{ route('how-it-works') }}">How It Works</a></li>
          <li><a href="{{ route('help') }}">Help &amp; FAQ</a></li>
          <li><a href="{{ route('contact') }}">Contact Us</a></li>
        </ul>
      </nav>

      <nav aria-labelledby="footer-legal-title">
        <h2 id="footer-legal-title">Trust &amp; Legal</h2>
        <ul>
          <li><a href="{{ route('legal.terms') }}">Terms of Service</a></li>
          <li><a href="{{ route('legal.privacy') }}">Privacy Notice</a></li>
          <li><a href="{{ route('legal.credits') }}">Photography &amp; Asset Credits</a></li>
          @php
            $runtimeFooterAnalytics = app(\App\Domain\Settings\Services\RuntimeProviderConfig::class);
          @endphp
          @if(
            $runtimeFooterAnalytics->analyticsProvider() === 'plausible'
            && filled($runtimeFooterAnalytics->plausibleDomain())
            && request()->route() !== null
            && request()->routeIs('home', 'services.*', 'fleet.*', 'deals.*', 'how-it-works', 'help', 'contact', 'legal.*')
          )
            <li>
              <button type="button" class="footer-consent-reset" data-analytics-manage hidden>
                Analytics settings
              </button>
            </li>
          @endif
        </ul>
      </nav>
    </div>

    @if(! empty($sltdaReg) || ! empty($companyReg))
      <p class="footer-registrations">
        @if(! empty($sltdaReg))
          <span>SLTDA Registration: <strong>{{ $sltdaReg }}</strong></span>
        @endif
        @if(! empty($sltdaReg) && ! empty($companyReg))
          <span aria-hidden="true"> &bull; </span>
        @endif
        @if(! empty($companyReg))
          <span>Company Registration: <strong>{{ $companyReg }}</strong></span>
        @endif
      </p>
    @endif

    @php
      $paymentOptions = $siteIdentity['paymentOptions'] ?? [];
      $hasSamplePayment = collect($paymentOptions)->contains(static fn (array $item): bool => (bool) ($item['is_sample'] ?? false));
    @endphp
    @if($paymentOptions !== [])
      <div
        id="payment-options"
        class="footer-settlement"
        aria-label="{{ $hasSamplePayment ? 'Sample settlement options' : 'Approved settlement options' }}"
        data-payment-strip
      >
        <div class="footer-settlement-head">
          <span class="footer-settlement-label">
            {{ $hasSamplePayment ? 'Sample settlement options' : 'Approved settlement options' }}
          </span>
          @if(count($paymentOptions) > 1)
            <button
              type="button"
              class="footer-settlement-toggle"
              data-payment-toggle
              aria-label="Pause settlement options animation"
            >Pause</button>
          @endif
        </div>
        <p class="visually-hidden" role="status" aria-live="polite" data-payment-status></p>

        <div class="footer-settlement-viewport" data-payment-viewport>
          <div class="footer-settlement-track" data-payment-track>
            <ul class="footer-settlement-list">
              @foreach($paymentOptions as $option)
                <li class="footer-settlement-pill" data-payment-item>
                  <img
                    src="{{ asset($option['svg']) }}"
                    alt="{{ $option['label'] }}@if(! empty($option['is_sample'])) (Sample)@endif"
                    width="88"
                    height="32"
                    decoding="async"
                  >
                  @if(! empty($option['is_sample']))
                    <span class="footer-settlement-sample">Sample</span>
                  @endif
                </li>
              @endforeach
            </ul>
            @if(count($paymentOptions) > 1)
              <ul class="footer-settlement-list footer-settlement-dup" aria-hidden="true">
                @foreach($paymentOptions as $option)
                  <li class="footer-settlement-pill">
                    <img
                      src="{{ asset($option['svg']) }}"
                      alt=""
                      width="88"
                      height="32"
                      decoding="async"
                    >
                    @if(! empty($option['is_sample']))
                      <span class="footer-settlement-sample">Sample</span>
                    @endif
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    @endif

    <div class="footer-baseline">
      <p>&copy; {{ now()->year }} Spinellanka. All rights reserved.</p>
      <p>Advance-booked transport in Sri Lanka. Every request stays pending until confirmed by staff.</p>
    </div>
  </div>
</footer>
