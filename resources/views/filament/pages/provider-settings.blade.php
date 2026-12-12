<x-filament-panels::page>
  <div class="space-y-6">
    <x-filament::section>
      <x-slot name="heading">Allowlisted Runtime Settings &amp; Precedence</x-slot>
      <x-slot name="description">
        Database overrides apply without editing PHP files or rewriting .env. Secret values are encrypted with Laravel encryption, masked safely, and excluded from logs and exports. Clearing an override restores the deployment .env fallback.
      </x-slot>

      <div class="grid gap-4 md:grid-cols-2 min-w-0">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 bg-white dark:bg-gray-900 min-w-0">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Site Identity &amp; Authority</h3>
            {{ ($this->getAction('configure_site')) }}
          </div>
          <dl class="space-y-2 text-sm">
            @foreach ($siteItems as $item)
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-1.5">
                <dt class="text-gray-600 dark:text-gray-400">{{ $item['label'] }}</dt>
                <dd class="font-medium text-gray-950 dark:text-white break-all">
                  {{ $item['masked'] }}
                  <span class="ml-1 inline-flex items-center rounded px-1.5 py-0.5 text-xs bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ $item['source'] }}
                  </span>
                </dd>
              </div>
            @endforeach
          </dl>
        </div>

        @isset($mfaPolicy)
          <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 bg-white dark:bg-gray-900 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
              <div>
                <h3 class="text-sm font-semibold text-gray-950 dark:text-white">MFA Authentication Policy</h3>
                <p class="text-xs text-gray-600 dark:text-gray-400">
                  Production defaults to Required. Local/demo defaults to Optional.
                </p>
              </div>
              @if ($this->getAction('configure_mfa_policy'))
                {{ ($this->getAction('configure_mfa_policy')) }}
              @endif
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
              <x-filament::badge :color="$mfaPolicy['required'] ? 'success' : 'warning'">
                {{ $mfaPolicy['required'] ? 'MFA Required' : 'MFA Optional' }}
              </x-filament::badge>
              <span class="text-gray-600 dark:text-gray-400">Source: {{ $mfaPolicy['source'] }}</span>
            </div>
          </div>
        @endisset
      </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-2 min-w-0">
      @foreach ($providerCards as $card)
        @php
          $state = $card['readiness']['state'] ?? 'Unknown';
          $isReady = str_contains($state, 'Ready') || str_contains($state, 'Configured') || str_contains($state, 'Fallback (No SLA)');
        @endphp
        <x-filament::section class="min-w-0 overflow-hidden">
          <x-slot name="heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span>{{ $card['title'] }}</span>
              <x-filament::badge :color="$isReady ? 'success' : 'warning'">
                {{ $state }}
              </x-filament::badge>
            </div>
          </x-slot>

          <dl class="space-y-2 text-sm mb-4">
            @foreach ($card['items'] as $item)
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-1.5">
                <dt class="text-gray-600 dark:text-gray-400">{{ $item['label'] }}</dt>
                <dd class="font-medium text-gray-950 dark:text-white break-all text-right">
                  @if ($item['is_secret'])
                    <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-medium {{ $item['configured'] ? 'bg-success-50 text-success-700 dark:bg-success-950 dark:text-success-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                      {{ $item['masked'] }}
                    </span>
                  @else
                    <span>{{ $item['masked'] }}</span>
                  @endif
                  <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ $item['source'] }})</span>
                </dd>
              </div>
            @endforeach
          </dl>

          @if (! empty($card['readiness']['notes']))
            <p class="text-xs text-gray-600 dark:text-gray-400 mb-4">
              {{ $card['readiness']['notes'] }}
            </p>
          @endif

          <div class="flex flex-wrap items-center gap-2">
            {{ ($this->getAction($card['action'])) }}

            <x-filament::button
              type="button"
              color="gray"
              size="sm"
              wire:click="testProvider('{{ $card['group'] }}')"
            >
              Test connection
            </x-filament::button>

            <x-filament::button
              type="button"
              color="gray"
              size="sm"
              wire:click="revertGroup('{{ $card['group'] }}')"
            >
              Use .env fallback
            </x-filament::button>
          </div>
        </x-filament::section>
      @endforeach
    </div>
  </div>
</x-filament-panels::page>

