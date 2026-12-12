<x-filament-panels::page>
  <div class="space-y-6">
    <form wire:submit="saveContactInfo" class="space-y-4">
      {{ $this->contactForm }}

      <div>
        <x-filament::button type="submit" color="primary">
          Save Contact &amp; Support Info
        </x-filament::button>
      </div>
    </form>

    @foreach ($mediaGroups as $groupTitle => $items)
      <x-filament::section>
        <x-slot name="heading">{{ $groupTitle }}</x-slot>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3 min-w-0">
          @foreach ($items as $item)
            @php
              $isDarkSurfaceLogo = in_array($item['slot'], ['brand.logo_dark', 'brand.footer_logo'], true);
              $isLightSurfaceLogo = in_array($item['slot'], ['brand.logo_light', 'brand.favicon'], true);
            @endphp
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 bg-white dark:bg-gray-900 flex flex-col gap-3 min-w-0">
              <div class="flex items-start justify-between gap-2 min-w-0 md:min-h-[3.25rem]">
                <div class="min-w-0">
                  <h3 class="text-sm font-semibold text-gray-950 dark:text-white leading-snug">{{ $item['label'] }}</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $item['slot'] }}</p>
                </div>
                <span class="shrink-0 whitespace-nowrap">
                  <x-filament::badge :color="$item['is_custom'] ? 'info' : 'gray'">
                    {{ $item['is_custom'] ? 'Custom Upload' : 'Default' }}
                  </x-filament::badge>
                </span>
              </div>

              <div
                @class([
                  'rounded-lg border flex items-center justify-center h-36 overflow-hidden',
                  'p-4 border-slate-800' => $isDarkSurfaceLogo,
                  'p-4 border-gray-200' => $isLightSurfaceLogo,
                  'p-2 border-gray-200 dark:border-gray-800 bg-gray-100 dark:bg-gray-950' => ! $isDarkSurfaceLogo && ! $isLightSurfaceLogo,
                ])
                @if ($isDarkSurfaceLogo)
                  style="background-color: #0c1445;"
                @elseif ($isLightSurfaceLogo)
                  style="background-color: #f8fafc;"
                @endif
              >
                @if ($item['exists'] && $item['url'])
                  <img
                    src="{{ $item['url'] }}"
                    alt="{{ $item['alt'] }}"
                    class="max-h-full max-w-full object-contain"
                  >
                @else
                  <span class="text-xs text-gray-500 dark:text-gray-400 text-center">No fallback asset on disk</span>
                @endif
              </div>

              <dl class="text-xs space-y-1 text-gray-600 dark:text-gray-400">
                <div><strong>Alt:</strong> {{ $item['alt'] }}</div>
                @if (! empty($item['source_credit']))
                  <div><strong>Provenance:</strong> {{ $item['source_credit'] }} @if(! empty($item['license_name'])) ({{ $item['license_name'] }}) @endif</div>
                @endif
              </dl>

              <div class="mt-auto flex flex-wrap items-center gap-2 pt-2">
                {{ ($this->replaceSlotAction)(['slot' => $item['slot'], 'label' => $item['label']]) }}

                @if ($item['is_custom'])
                  {{ ($this->restoreDefaultAction)(['slot' => $item['slot']]) }}
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </x-filament::section>
    @endforeach
  </div>
</x-filament-panels::page>

