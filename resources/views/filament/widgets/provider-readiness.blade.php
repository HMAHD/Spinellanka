<x-filament-widgets::widget>
    <x-filament::section
        heading="Provider Readiness"
        description="Non-secret environment configuration checks. Secrets remain outside Filament."
        icon="heroicon-o-adjustments-horizontal"
    >
        <x-slot name="headerEnd">
            <a
                wire:navigate href="{{ $configUrl }}"
                class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-400"
            >
                Configuration
            </a>
        </x-slot>

        @if ($hasError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950 dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-100">
                Provider readiness summary unavailable.
            </div>
        @elseif ($providers === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">
                No provider checks reported.
            </p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10" role="list">
                @foreach ($providers as $item)
                    <li class="py-2 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $item['capability'] }}
                                </p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    {{ $item['provider'] }} &middot; {{ $item['notes'] }}
                                </p>
                            </div>
                            <span class="shrink-0 rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:bg-white/10 dark:text-gray-200">
                                {{ $item['state'] }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

