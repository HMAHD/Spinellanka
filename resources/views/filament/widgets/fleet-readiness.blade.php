<x-filament-widgets::widget>
    <x-filament::section
        heading="Fleet Readiness"
        description="First 5 fleet units showing current availability block and tied chauffeur state."
        icon="heroicon-o-truck"
    >
        <x-slot name="headerEnd">
            <a
                wire:navigate href="{{ $fleetUrl }}"
                class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-400"
            >
                All vehicles
            </a>
        </x-slot>

        @if ($hasError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950 dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-100">
                Fleet readiness temporarily unavailable.
            </div>
        @elseif ($rows === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">
                No fleet vehicles recorded yet.
            </p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10" role="list">
                @foreach ($rows as $row)
                    <li class="py-2.5 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        wire:navigate href="{{ $row['url'] }}"
                                        class="text-sm font-semibold text-gray-950 hover:underline dark:text-white"
                                    >
                                        {{ $row['unit'] }}
                                    </a>
                                    <span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-800 dark:bg-white/10 dark:text-gray-200">
                                        {{ $row['statusLabel'] }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    Tied chauffeur: {{ $row['driverLabel'] }} &middot; Now: {{ $row['activeBlock'] }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Next: {{ $row['nextUse'] }}
                                </p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

