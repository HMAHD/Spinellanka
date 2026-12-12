@php
  /** @var \App\Models\Vehicle $vehicle */
  /** @var \Carbon\CarbonInterface $holdExpiresAt */
  /** @var string $releaseRoute */
  /** @var string $vehiclesRoute */
@endphp

<div class="hold-active-banner" role="status" aria-live="polite" data-hold-expires-at="{{ $holdExpiresAt->toIso8601String() }}">
  <div class="hold-text">
    <strong>Vehicle Hold Active:</strong> We have locked <strong>{{ $vehicle->make }} {{ $vehicle->model }} ({{ $vehicle->license_plate }})</strong> for 15 minutes (expires {{ $holdExpiresAt->copy()->timezone('Asia/Colombo')->format('H:i') }} Asia/Colombo). Complete this form to submit an advance request that remains pending until staff confirmation.
  </div>
  <div class="hold-banner-actions">
    <span class="hold-countdown-pill" data-hold-countdown>Active hold</span>
    <form method="POST" action="{{ $releaseRoute }}" class="hold-release-form">
      @csrf
      <button type="submit" class="button ghost">Release hold &amp; change vehicle</button>
    </form>
  </div>
</div>

<div class="hold-expired-banner" data-hold-expired-banner hidden role="alert">
  <div>
    <strong>15-minute checkout hold expired.</strong>
    <span>Please return to live vehicle availability to select an available unit again.</span>
  </div>
  <a class="button" href="{{ $vehiclesRoute }}">Return to available vehicles</a>
</div>

