@php
  /** @var array<int, array{label: string, value: string}> $pills */
  $summaryLabel = $summaryLabel ?? 'Selected search criteria';
  $editUrl = $editUrl ?? route('booking.ride');
  $editLabel = $editLabel ?? 'Modify search';
@endphp

<section class="modify-summary-wrap" aria-label="{{ $summaryLabel }}">
  <div class="modify-summary-desktop">
    <div class="criteria-summary-content">
      @foreach($pills as $pill)
        <div class="summary-pill">
          <span class="pill-label">{{ $pill['label'] }}</span>
          <span class="pill-value">{!! $pill['html'] ?? e($pill['value']) !!}</span>
        </div>
      @endforeach
    </div>
    <a href="{{ $editUrl }}" class="button ghost">{{ $editLabel }}</a>
  </div>

  <details class="modify-summary-mobile">
    <summary>{{ $summaryLabel }} &mdash; tap to inspect or change</summary>
    <dl class="modify-mobile-list">
      @foreach($pills as $pill)
        <div>
          <dt>{{ $pill['label'] }}</dt>
          <dd>{!! $pill['html'] ?? e($pill['value']) !!}</dd>
        </div>
      @endforeach
    </dl>
    <a href="{{ $editUrl }}" class="button ghost">{{ $editLabel }}</a>
  </details>
</section>

