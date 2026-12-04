@extends('layouts.app')

@section('title', 'Continue to Secure Payment — Spinellanka')
@section('meta_robots', 'noindex, nofollow')
@section('skip_target', 'main-content')

@section('content')
<main id="main-content" class="payment-redirect-page" tabindex="-1">
  <div class="payment-redirect-panel">
    <span class="payment-redirect-label">Payment</span>
    <h1>Continue to secure checkout</h1>
    <p>We are opening the payment provider’s checkout. You can use the button below if the redirect does not start.</p>
    <dl class="payment-redirect-summary">
      <div><dt>Booking reference</dt><dd>{{ $booking->reference }}</dd></div>
      <div><dt>Proposal version</dt><dd>v{{ $proposal->version }}</dd></div>
      <div><dt>Amount to pay</dt><dd>{{ $proposal->currency }} {{ number_format(($proposal->deposit_required ? $proposal->deposit_amount_minor_units : $proposal->total_amount_minor_units) / 100, 2) }}</dd></div>
    </dl>
    <form id="payment-gateway-form" method="{{ $session->httpMethod }}" action="{{ $session->checkoutUrl }}">
      @foreach($session->formFields as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
      @endforeach
      <button type="submit" class="primary-action">Continue to payment provider &rarr;</button>
    </form>
    <p class="payment-redirect-note">Payment details are entered on the provider’s checkout page.</p>
  </div>
</main>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('payment-gateway-form');
    if (form) form.submit();
  });
</script>
@endsection
