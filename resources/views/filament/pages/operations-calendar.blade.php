<x-filament-panels::page>
  @php
    $data = $this->getViewData();
    $heading = $data['heading'];
    $items = $data['items'];
    $vehicles = $data['vehicles'];
    $alerts = $data['alerts'];
    $canViewBookings = $data['canViewBookings'] ?? false;
  @endphp

  <div
    class="space-y-6"
    x-data="{
      init() {
        if (window.innerWidth < 768 && ! new URLSearchParams(window.location.search).has('view')) {
          $wire.setViewMode('agenda');
        }
      }
    }"
  >
    <!-- Section 1: Operational Alerts Banner -->
    @if (!empty($alerts))
      <section aria-labelledby="alerts-heading" class="rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-700 dark:bg-amber-950">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5 text-amber-700 dark:text-amber-400" />
            <h2 id="alerts-heading" class="text-sm font-bold tracking-tight text-amber-900 dark:text-amber-200">
              Operational Alerts &amp; Scheduling Friction ({{ count($alerts) }})
            </h2>
          </div>
          <span class="text-xs font-medium text-amber-700 dark:text-amber-400">Action Required</span>
        </div>

        <div class="space-y-2">
          @foreach ($alerts as $alert)
            <div class="flex flex-wrap items-start justify-between gap-2 rounded-lg border bg-white p-2.5 shadow-sm dark:bg-gray-900 {{ $alert->severity->value === 'critical' ? 'border-rose-400 text-rose-950 dark:border-rose-600 dark:text-rose-200' : 'border-amber-300 text-amber-950 dark:border-amber-600 dark:text-amber-200' }}">
              <div class="flex items-start gap-2">
                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold tracking-wide uppercase {{ $alert->severity->value === 'critical' ? 'bg-rose-100 text-rose-800 dark:bg-rose-900 dark:text-rose-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200' }}">
                  {{ $alert->severity->label() }}
                </span>
                <div>
                  <strong class="text-xs font-semibold">{{ $alert->title }}</strong>
                  <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $alert->description }}</p>
                </div>
              </div>
              @if ($canViewBookings && $alert->booking_id)
                <a
                  wire:navigate href="{{ \App\Filament\Resources\Operations\Bookings\BookingResource::getUrl('view', ['record' => $alert->booking_id]) }}"
                  class="inline-flex min-h-[36px] items-center rounded border border-gray-300 bg-white px-2.5 py-1 font-mono text-xs font-bold text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700"
                >
                  {{ $alert->booking_reference ?? 'Open booking' }}
                </a>
              @endif
            </div>
          @endforeach
        </div>
      </section>
    @endif

    <!-- Section 2: Command & Control Toolbar -->
    <header class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <!-- View Mode Switcher -->
      <div class="inline-flex flex-wrap rounded-lg border border-gray-200 p-1 dark:border-gray-700 dark:bg-gray-800" role="tablist" aria-label="Calendar view format">
        @foreach (['agenda' => 'Agenda', 'day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $modeKey => $modeLabel)
          <button
            type="button"
            wire:click="setViewMode('{{ $modeKey }}')"
            class="sl-cal-btn inline-flex items-center justify-center rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ $viewMode === $modeKey ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-700 hover:text-gray-950 dark:text-gray-300 dark:hover:text-white' }} {{ in_array($modeKey, ['agenda', 'day'], true) ? 'sm:order-last' : '' }}"
            role="tab"
            aria-selected="{{ $viewMode === $modeKey ? 'true' : 'false' }}"
          >
            {{ $modeLabel }}
          </button>
        @endforeach
      </div>

      <!-- Date Period Navigation -->
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          wire:click="previousPeriod"
          class="sl-cal-btn inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white p-2 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
          aria-label="Previous time interval"
        >
          <x-filament::icon icon="heroicon-o-chevron-left" class="h-4 w-4" />
        </button>

        <button
          type="button"
          wire:click="today"
          class="sl-cal-btn inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
        >
          Today
        </button>

        <button
          type="button"
          wire:click="nextPeriod"
          class="sl-cal-btn inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white p-2 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
          aria-label="Next time interval"
        >
          <x-filament::icon icon="heroicon-o-chevron-right" class="h-4 w-4" />
        </button>

        <h1 class="ml-1 text-base font-bold tracking-tight text-gray-900 dark:text-white">
          {{ $heading }}
        </h1>
      </div>

      <!-- Vehicle Filter Dropdown -->
      <div class="flex flex-wrap items-center gap-2">
        <label for="vehicle-filter" class="text-xs font-semibold text-gray-600 dark:text-gray-400">Fleet Vehicle:</label>
        <select
          id="vehicle-filter"
          wire:change="setVehicleId($event.target.value)"
          class="sl-cal-btn rounded-lg border-gray-300 text-xs font-medium text-gray-900 shadow-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        >
          <option value="">All Vehicles (Entire 5-Car Fleet)</option>
          @foreach ($vehicles as $veh)
            <option value="{{ $veh->id }}" {{ $vehicleId === $veh->id ? 'selected' : '' }}>
              {{ $veh->make }} {{ $veh->model }} ({{ $veh->license_plate }})
            </option>
          @endforeach
        </select>
      </div>
    </header>

    <!-- Section 3: Calendar / Agenda Surface -->
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
      @if ($viewMode === 'month' || $viewMode === 'week')
        <div
          class="sl-calendar-scroll"
          tabindex="0"
          role="region"
          aria-label="Operations schedule calendar grid"
        >
          <div class="sl-calendar-surface">
            <!-- Day Headers (Monday to Sunday) -->
            <div class="mb-1 grid grid-cols-7 gap-1 border-b border-gray-200 py-2 text-center text-xs font-bold tracking-wider text-gray-600 uppercase dark:border-gray-800 dark:text-gray-300">
              <div>Mon</div>
              <div>Tue</div>
              <div>Wed</div>
              <div>Thu</div>
              <div>Fri</div>
              <div>Sat</div>
              <div>Sun</div>
            </div>

            <!-- Month / Week Grid -->
            <div class="calendar-grid">
              @foreach ($items as $dateKey => $cellBlocks)
                @php
                  $cellCarbon = \Carbon\Carbon::parse($dateKey, 'Asia/Colombo');
                  $isToday = $cellCarbon->isToday();
                  $isCurrentMonth = $cellCarbon->format('Y-m') === \Carbon\Carbon::parse($activeDate, 'Asia/Colombo')->format('Y-m');
                @endphp
                <div class="calendar-cell {{ $viewMode === 'month' && !$isCurrentMonth ? 'calendar-cell-other-month' : '' }}">
                  <div class="mb-1.5 flex items-center justify-between border-b border-gray-100 pb-1 dark:border-gray-800">
                    <span class="text-xs font-bold {{ $isToday ? 'inline-flex h-5 w-5 items-center justify-center rounded-full bg-primary-600 text-white' : 'text-gray-700 dark:text-gray-300' }}">
                      {{ $cellCarbon->format('j') }}
                    </span>
                    <span class="text-[10px] font-medium text-gray-500 dark:text-gray-400">
                      {{ count($cellBlocks) > 0 ? count($cellBlocks).' block(s)' : '' }}
                    </span>
                  </div>

                  <div class="flex-1 space-y-1 overflow-y-auto">
                    @foreach ($cellBlocks as $block)
                      <div class="cal-block-item border-pattern-{{ $block->border_style }} {{ $block->badge_class }} {{ $block->has_conflict ? 'ring-2 ring-rose-500 ring-offset-1' : '' }}">
                        <div class="flex items-center justify-between gap-1 font-bold">
                          <span class="inline-flex items-center gap-0.5 truncate">
                            <x-filament::icon icon="{{ $block->kind_icon }}" class="inline h-3 w-3 shrink-0" />
                            <span>{{ $block->starts_at->format('H:i') }}</span>
                          </span>
                          <span class="shrink-0 rounded bg-black/10 px-1 py-0.5 text-[9px] tracking-wide uppercase dark:bg-white/10">
                            {{ $block->kind_label }}
                          </span>
                        </div>

                        <div class="mt-0.5 truncate text-[11px] font-medium">
                          {{ $block->vehicle_plate }} &bull; {{ $block->service_label }}
                        </div>

                        @if ($canViewBookings && $block->booking_id)
                          <a
                            wire:navigate href="{{ \App\Filament\Resources\Operations\Bookings\BookingResource::getUrl('view', ['record' => $block->booking_id]) }}"
                            class="mt-0.5 inline-block font-mono text-[10px] font-bold underline"
                          >
                            {{ $block->booking_reference }}
                          </a>
                        @endif

                        @if ($block->driver_name)
                          <div class="mt-0.5 flex items-center gap-1 truncate text-[10px] opacity-90">
                            <span>Driver: {{ $block->driver_name }}</span>
                            @if ($block->is_replacement)
                              <span class="text-[9px] font-bold text-amber-800 dark:text-amber-300">(Rep)</span>
                            @endif
                          </div>
                        @endif

                        @if ($block->has_conflict)
                          <div class="mt-1 flex items-center gap-0.5 rounded bg-rose-50 px-1 py-0.5 text-[9px] font-bold text-rose-700 dark:bg-rose-950/80 dark:text-rose-300">
                            <x-filament::icon icon="heroicon-o-exclamation-triangle" class="inline h-2.5 w-2.5" />
                            <span>Schedule Conflict</span>
                          </div>
                        @endif
                      </div>
                    @endforeach
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @elseif ($viewMode === 'day')
        <!-- Day Timeline / List View -->
        <div class="space-y-3">
          @if (empty($items))
            <div class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">
              No schedule blocks allocated for this date.
            </div>
          @else
            @foreach ($items as $block)
              <div class="rounded-lg border-pattern-{{ $block->border_style }} {{ $block->badge_class }} p-3 {{ $block->has_conflict ? 'ring-2 ring-rose-500' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <x-filament::icon icon="{{ $block->kind_icon }}" class="h-5 w-5" />
                    <span class="text-sm font-bold">{{ $block->starts_at->format('h:i A') }} – {{ $block->ends_at->format('h:i A') }}</span>
                    <span class="rounded bg-black/10 px-2 py-0.5 text-xs font-bold tracking-wider uppercase dark:bg-white/10">
                      {{ $block->kind_label }}
                    </span>
                  </div>
                  <div class="font-mono text-xs font-bold">
                    {{ $block->vehicle_name }} ({{ $block->vehicle_plate }})
                  </div>
                </div>

                <div class="mt-2 text-xs text-gray-800 dark:text-gray-200">
                  <strong>Service:</strong> {{ $block->service_label }}
                  @if ($canViewBookings && $block->booking_id)
                    &bull; <strong>Ref:</strong>
                    <a
                      wire:navigate href="{{ \App\Filament\Resources\Operations\Bookings\BookingResource::getUrl('view', ['record' => $block->booking_id]) }}"
                      class="font-mono font-bold underline"
                    >
                      {{ $block->booking_reference }}
                    </a>
                  @endif
                  @if ($block->driver_name)
                    &bull; <strong>Driver:</strong> {{ $block->driver_name }} {{ $block->is_replacement ? '(Replacement Chauffeur)' : '(Tied Driver)' }}
                  @endif
                </div>

                @if ($canViewBookings && $block->notes)
                  <p class="mt-1 text-xs italic opacity-85">Note: {{ $block->notes }}</p>
                @endif

                @if ($block->has_conflict)
                  <div class="mt-2 inline-flex items-center gap-1 rounded bg-rose-100 px-2 py-1 text-xs font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-3.5 w-3.5" />
                    <span>Critical: Vehicle schedule overlaps with another active block!</span>
                  </div>
                @endif
              </div>
            @endforeach
          @endif
        </div>
      @elseif ($viewMode === 'agenda')
        <!-- Agenda View -->
        <div class="space-y-6">
          @foreach ($items as $dateKey => $agendaItems)
            @php
              $dateCarbon = \Carbon\Carbon::parse($dateKey, 'Asia/Colombo');
            @endphp
            <div>
              <h3 class="mb-2 border-b border-gray-200 pb-1 text-xs font-bold tracking-wider text-gray-600 uppercase dark:border-gray-800 dark:text-gray-300">
                {{ $dateCarbon->format('l, d F Y') }} ({{ count($agendaItems) }} trip(s))
              </h3>

              @if (empty($agendaItems))
                <div class="py-1 text-xs italic text-gray-500 dark:text-gray-400">No scheduled journeys</div>
              @else
                <div class="space-y-2">
                  @foreach ($agendaItems as $trip)
                    <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-800 dark:bg-gray-900 {{ $trip->has_conflict ? 'border-rose-400' : '' }}">
                      <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="text-sm font-bold text-primary-700 dark:text-primary-400">{{ $trip->time_formatted }}</span>
                          <span class="text-xs font-semibold text-gray-900 dark:text-white">{{ $trip->service_label }}</span>
                          @if ($canViewBookings && $trip->booking_id)
                            <a
                              wire:navigate href="{{ \App\Filament\Resources\Operations\Bookings\BookingResource::getUrl('view', ['record' => $trip->booking_id]) }}"
                              class="rounded bg-gray-100 px-2 py-0.5 font-mono text-xs font-bold text-gray-900 hover:underline dark:bg-gray-800 dark:text-gray-100"
                            >
                              {{ $trip->booking_reference }}
                            </a>
                          @endif
                        </div>

                        <div class="font-mono text-xs font-medium text-gray-600 dark:text-gray-300">
                          {{ $trip->vehicle_plate }}
                        </div>
                      </div>

                      <div class="mt-2 text-xs text-gray-700 dark:text-gray-300">
                        @if ($canViewBookings)
                          <strong>Route:</strong> {{ $trip->origin_text }}
                          @if ($trip->destination_text)
                            &rarr; {{ $trip->destination_text }}
                          @endif
                        @else
                          <strong>Allocation:</strong> Schedule block #{{ $trip->id }} ({{ $trip->vehicle_name }})
                        @endif
                      </div>

                      <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-2 text-xs dark:border-gray-800">
                        <div>
                          @if ($trip->driver_name)
                            <span>Chauffeur: <strong>{{ $trip->driver_name }}</strong> {{ $trip->is_replacement_driver ? '(Replacement)' : '' }}</span>
                          @elseif ($trip->service_type === 'rent')
                            <span class="font-medium text-gray-600 dark:text-gray-400">Self-Drive Rental</span>
                          @elseif ($canViewBookings && $trip->booking_reference)
                            <span class="font-semibold text-rose-600 dark:text-rose-400">Chauffeur: Unassigned</span>
                          @else
                            <span class="font-medium text-gray-500 dark:text-gray-400">Operational Block</span>
                          @endif
                        </div>
                        @if ($trip->trip_status_label)
                          <span class="font-semibold text-primary-700 dark:text-primary-300">
                            Status: {{ $trip->trip_status_label }}
                          </span>
                        @endif
                      </div>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>
</x-filament-panels::page>
