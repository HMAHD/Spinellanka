@php
  /** @var \App\Models\Promotion $promotion */
  $isDemoPromo = ! app()->isProduction() && $promotion->isSyntheticStagingRecord();
  $isSamplePromo = $promotion->isSampleUnverified();

  $valueLabel = match ($promotion->discount_type) {
    \App\Domain\Booking\Enums\PromotionDiscountType::PercentageBasisPoints =>
      rtrim(rtrim(number_format($promotion->discount_value / 100, 2), '0'), '.') . '% off',
    \App\Domain\Booking\Enums\PromotionDiscountType::FixedAmount =>
      'US$' . number_format($promotion->discount_value / 100, 0) . ' off',
  };

  $validityParts = [];
  if ($promotion->starts_at) {
    $validityParts[] = 'From ' . $promotion->starts_at->copy()->timezone('Asia/Colombo')->format('j M Y');
  }
  if ($promotion->ends_at) {
    $validityParts[] = 'until ' . $promotion->ends_at->copy()->timezone('Asia/Colombo')->format('j M Y');
  }
  $validityLabel = count($validityParts) > 0
    ? implode(' ', $validityParts) . ' (Asia/Colombo)'
    : 'Active non-stacking service offer';

  $targetUrl = route('deals.index', array_filter([
    'service' => $promotion->service_type?->value,
    'promotion' => $promotion->id,
  ]));
@endphp

<article class="offer-item" data-promotion-card>
  <div class="offer-stub">
    <span class="offer-stub-kicker">{{ $promotion->service_type?->label() ?? $promotion->scope->label() }}</span>
    <p class="offer-value">{{ $valueLabel }}</p>
    @if($isSamplePromo)
      <div class="badge-row">
        <span class="badge badge-sample" title="Unverified sample promotion card — excluded from production checkout until verified by Owner">Sample</span>
      </div>
    @else
      <span class="offer-stub-rule">Non-stacking</span>
    @endif
  </div>
  <div class="offer-body">
    @if(!empty($promotion->artwork_path))
      <img src="{{ Storage::disk('public')->url($promotion->artwork_path) }}" alt="" loading="lazy" style="width:100%;max-height:12rem;object-fit:contain">
    @endif
    <h3>{{ $promotion->name }}</h3>
    <p>{{ $promotion->explanation }}</p>
    <p class="offer-rules">{{ $validityLabel }} &bull; Applied automatically when eligible.</p>
    <a class="button" href="{{ $targetUrl }}">See eligible packages</a>
  </div>
</article>
