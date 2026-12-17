<x-filament-widgets::widget>
    <x-filament::section
        heading="Upcoming Operations (Next 24h)"
        description="Authoritative schedule times in Asia/Colombo (capped at 10 entries)."
        icon="heroicon-o-calendar-days"
    >
        <x-slot name="headerEnd">
            @if ($calendarUrl)
                <a
                    wire:navigate href="{{ $calendarUrl }}"
                    class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-400"
                >
                    Full schedule
                </a>
            @endif
        </x-slot>

        @if ($hasError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950 dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-100">
                Upcoming schedule temporarily unavailable.
            </div>
        @elseif ($rows === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">
                No scheduled operations in the next 24 hours.
            </p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10" role="list">
                @foreach ($rows as $row)
                    <li class="py-2.5 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                                    <span class="font-semibold text-gray-950 dark:text-white">{{ $row['timeLabel'] }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $row['serviceLabel'] }}</span>
                                    @if ($row['hasConflict'])
                                        <span class="inline-flex items-center gap-1 rounded bg-danger-100 px-1.5 py-0.5 text-[11px] font-semibold text-danger-800 dark:bg-danger-950 dark:text-danger-200">
                                            Conflict
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $row['vehicleLabel'] }} &middot; {{ $row['driverLabel'] }}
                                </p>
                                <p class="truncate text-xs text-gray-600 dark:text-gray-400">
                                    {{ $row['routeSummary'] }}
                                </p>
                            </div>
                            @if ($row['url'] && $row['reference'])
                                <a
                                    wire:navigate href="{{ $row['url'] }}"
                                    class="inline-flex shrink-0 items-center rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-900 dark:text-gray-100 dark:hover:bg-white/5"
                                >
                                    {{ $row['reference'] }}
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

