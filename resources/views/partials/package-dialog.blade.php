<dialog id="package-details-dialog" class="package-dialog" closedby="any" aria-labelledby="dialog-pkg-title">
  <div class="dialog-shell">
    <div class="dialog-header">
      <h2 id="dialog-pkg-title" tabindex="-1">Package details</h2>
      <button id="dialog-close-btn" class="dialog-close-btn" type="button" autofocus>Close</button>
    </div>
    <div id="dialog-pkg-content" class="dialog-body"></div>
    <div class="dialog-footer">
      <a id="dialog-full-page-link" class="button ghost" href="{{ route('deals.index') }}">View full package page</a>
      <a id="dialog-start-link" class="button" href="{{ route('booking.ride') }}">Start request</a>
    </div>
  </div>
</dialog>

<section id="package-details-fallback" class="package-dialog-fallback" aria-labelledby="fallback-pkg-title" hidden>
  <div class="dialog-header">
    <h2 id="fallback-pkg-title" tabindex="-1">Package details</h2>
    <button id="fallback-close-btn" class="dialog-close-btn" type="button">Close</button>
  </div>
  <div id="fallback-pkg-content" class="dialog-body"></div>
  <div class="dialog-footer">
    <a id="fallback-full-page-link" class="button ghost" href="{{ route('deals.index') }}">View full package page</a>
    <a id="fallback-start-link" class="button" href="{{ route('booking.ride') }}">Start request</a>
  </div>
</section>

