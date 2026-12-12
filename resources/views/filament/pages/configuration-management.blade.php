<x-filament-panels::page>
  @if ($hasSyntheticState)
    <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
      <strong>CHG-003 Staging Synthetic State Active:</strong> Database contains synthetic staging fixtures. Production configuration export remains strictly blocked until replaced with client-approved fleet, imagery, rates, and legal inputs.
    </div>
  @endif

  <div class="grid min-w-0 gap-6">
    <section class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Active Configuration Snapshot</h2>
        <span class="text-xs text-gray-500 dark:text-gray-400">Environment secrets remain managed outside Filament.</span>
      </div>
      @if ($activeSnapshot)
        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Version</dt>
            <dd class="mt-0.5 font-mono font-semibold text-gray-950 dark:text-white">v{{ $activeSnapshot->version_number }}</dd>
          </div>
          <div>
            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Classification</dt>
            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $activeSnapshot->package_classification->label() }}</dd>
          </div>
          <div>
            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Checksum (SHA-256)</dt>
            <dd class="mt-0.5 break-all font-mono text-xs text-gray-800 dark:text-gray-200">{{ $activeSnapshot->checksum_sha256 }}</dd>
          </div>
          <div>
            <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">Applied (UTC)</dt>
            <dd class="mt-0.5 font-mono text-xs text-gray-800 dark:text-gray-200">{{ $activeSnapshot->applied_at?->toIso8601String() ?? '—' }}</dd>
          </div>
        </dl>
      @else
        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
          No configuration snapshot has been imported yet. Use <code>php artisan config:import-package</code>.
        </p>
      @endif
    </section>

    <section class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-gray-950 dark:text-white">Provider &amp; Integration Readiness (Non-Secret)</h2>
        <span class="text-xs text-gray-500 dark:text-gray-400">Read-only diagnostics (no key values rendered or editable)</span>
      </div>

      <!-- Mobile stacked cards -->
      <ul class="mt-4 space-y-3 md:hidden" role="list">
        @foreach ($providers as $provider)
          <li class="rounded-lg border border-gray-200 p-3 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $provider['capability'] }}</span>
              <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-100">
                {{ $provider['state'] }}
              </span>
            </div>
            <p class="mt-1 font-mono text-xs text-gray-700 dark:text-gray-300">Adapter: {{ $provider['provider'] }}</p>
            @if ($provider['missing_keys'] !== [])
              <p class="mt-1 break-words font-mono text-xs text-amber-800 dark:text-amber-300">
                Missing keys: {{ implode(', ', $provider['missing_keys']) }}
              </p>
            @endif
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $provider['notes'] }}</p>
          </li>
        @endforeach
      </ul>

      <!-- Desktop horizontal table -->
      <div class="mt-4 hidden max-w-full overflow-x-auto md:block" tabindex="0" role="region" aria-label="Provider readiness table">
        <table class="min-w-[40rem] w-full text-left text-sm">
          <thead class="border-b border-gray-200 text-xs tracking-wide text-gray-600 uppercase dark:border-gray-800 dark:text-gray-400">
            <tr>
              <th class="py-2 pr-4">Capability</th>
              <th class="py-2 pr-4">Adapter</th>
              <th class="py-2 pr-4">State</th>
              <th class="py-2 pr-4">Missing Keys</th>
              <th class="py-2">Notes</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach ($providers as $provider)
              <tr>
                <td class="py-2.5 pr-4 font-semibold text-gray-950 dark:text-white">{{ $provider['capability'] }}</td>
                <td class="py-2.5 pr-4 font-mono text-xs text-gray-800 dark:text-gray-200">{{ $provider['provider'] }}</td>
                <td class="py-2.5 pr-4">
                  <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-100">
                    {{ $provider['state'] }}
                  </span>
                </td>
                <td class="py-2.5 pr-4 font-mono text-xs text-gray-700 dark:text-gray-300">
                  {{ $provider['missing_keys'] === [] ? '—' : implode(', ', $provider['missing_keys']) }}
                </td>
                <td class="py-2.5 text-gray-600 dark:text-gray-400">{{ $provider['notes'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

    <section class="min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
      <h2 class="text-base font-semibold text-gray-950 dark:text-white">Snapshot History</h2>

      <!-- Mobile stacked cards / empty state -->
      <div class="mt-4 md:hidden">
        @forelse ($snapshots as $snap)
          <div class="mb-3 rounded-lg border border-gray-200 p-3 last:mb-0 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-mono text-sm font-semibold text-gray-950 dark:text-white">v{{ $snap->version_number }}</span>
              <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $snap->is_active ? 'bg-success-100 text-success-800 dark:bg-success-950 dark:text-success-200' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">
                {{ $snap->is_active ? 'Active' : 'Historical' }}
              </span>
            </div>
            <p class="mt-1 text-xs text-gray-700 dark:text-gray-300">{{ $snap->package_classification->label() }}</p>
            <p class="mt-1 font-mono text-xs text-gray-500 dark:text-gray-400">{{ substr($snap->checksum_sha256, 0, 16) }}…</p>
            @if ($snap->notes)
              <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $snap->notes }}</p>
            @endif
          </div>
        @empty
          <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">
            No configuration snapshots recorded yet.
          </p>
        @endforelse
      </div>

      <!-- Desktop horizontal table -->
      <div class="mt-4 hidden max-w-full overflow-x-auto md:block" tabindex="0" role="region" aria-label="Configuration snapshot history table">
        <table class="min-w-[36rem] w-full text-left text-sm">
          <thead class="border-b border-gray-200 text-xs tracking-wide text-gray-600 uppercase dark:border-gray-800 dark:text-gray-400">
            <tr>
              <th class="py-2 pr-4">Version</th>
              <th class="py-2 pr-4">Classification</th>
              <th class="py-2 pr-4">Status</th>
              <th class="py-2 pr-4">Checksum</th>
              <th class="py-2">Notes</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($snapshots as $snap)
              <tr>
                <td class="py-2.5 pr-4 font-mono font-medium text-gray-950 dark:text-white">v{{ $snap->version_number }}</td>
                <td class="py-2.5 pr-4 text-gray-800 dark:text-gray-200">{{ $snap->package_classification->label() }}</td>
                <td class="py-2.5 pr-4">
                  <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $snap->is_active ? 'bg-success-100 text-success-800 dark:bg-success-950 dark:text-success-200' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">
                    {{ $snap->is_active ? 'Active' : 'Historical' }}
                  </span>
                </td>
                <td class="py-2.5 pr-4 font-mono text-xs text-gray-700 dark:text-gray-300">{{ substr($snap->checksum_sha256, 0, 16) }}…</td>
                <td class="py-2.5 text-gray-600 dark:text-gray-400">{{ $snap->notes ?? '—' }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="py-6 text-center text-gray-500 dark:text-gray-400">
                  No configuration snapshots recorded yet.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>
  </div>
</x-filament-panels::page>
