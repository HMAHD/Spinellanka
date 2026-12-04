@php
  $fallbackArt ??= null;
  $cardImage = ($deal->isMediaApproved() && $deal->image_path) ? $deal->image_path : $fallbackArt;
@endphp
<article class="deal-card">
  @if($cardImage)
    <img class="deal-card-media" src="{{ $cardImage }}" alt="{{ $deal->isMediaApproved() ? ($deal->image_alt ?? $deal->title) : $deal->service_type->label().' service artwork' }}" width="640" height="400" loading="lazy" decoding="async">
  @else
    <div class="deal-card-media deal-media-fallback">{{ $deal->service_type->label() }}</div>
  @endif
  <header class="deal-card-header">
    <div class="deal-badges">
      <span class="service-tag">{{ $deal->service_type->label() }}</span>
      @if($deal->is_featured)<span class="featured-tag">Featured</span>@endif
      @if($deal->promotion)<span class="promotion-tag">Promotion included</span>@endif
    </div>
    <h3><a class="card-link" href="{{ route('deals.show', $deal->slug) }}">{{ $deal->title }}</a></h3>
  </header>
  <div class="deal-card-content">
    <p>{{ $deal->summary }}</p>
    @if(!empty($deal->preset_payload))
      <ul class="deal-meta-chips" aria-label="Package details">
        @if(!empty($deal->preset_payload['airport']))<li>{{ $deal->preset_payload['airport'] }} Airport</li>@endif
        @if(!empty($deal->preset_payload['destination']) || !empty($deal->preset_payload['destination_text']))
          <li>To {{ $deal->preset_payload['destination'] ?? $deal->preset_payload['destination_text'] }}</li>
        @elseif(!empty($deal->preset_payload['origin']) || !empty($deal->preset_payload['origin_text']))
          <li>From {{ $deal->preset_payload['origin'] ?? $deal->preset_payload['origin_text'] }}</li>
        @endif
        @if(!empty($deal->preset_payload['duration_days']))<li>{{ $deal->preset_payload['duration_days'] }} days</li>@endif
        @if(!empty($deal->preset_payload['passenger_count']))<li>Up to {{ $deal->preset_payload['passenger_count'] }} guests</li>@endif
      </ul>
    @endif
  </div>
  <footer class="deal-card-footer"><span class="deal-cta">Explore package &rarr;</span></footer>
</article>
