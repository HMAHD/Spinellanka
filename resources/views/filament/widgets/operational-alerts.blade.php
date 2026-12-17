<x-filament-widgets::widget>
    <x-filament::section
        heading="Operational Alerts"
        description="Bounded to the next 48 hours and latest failure events."
        icon="heroicon-o-exclamation-triangle"
    >
        <x-slot name="headerEnd">
            @if ($calendarUrl)
                <a
                    wire:navigate href="{{ $calendarUrl }}"
                    class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-400"
                >
                    Open calendar
                </a>
            @endif
        </x-slot>

        @if ($hasError)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950 dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-100">
                Operational alerts temporarily unavailable.
            </div>
        @elseif ($rows === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">
                No active operational alerts in the next 48-hour window.
            </p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-white/10" role="list">
                @foreach ($rows as $row)
                    @php
                        $isCritical = $row['severity']->value === 'critical';
                    @endphp
                    <li class="py-2.5 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold {{ $isCritical ? 'bg-danger-100 text-danger-800 dark:bg-danger-950 dark:text-danger-200' : 'bg-warning-100 text-warning-800 dark:bg-warning-950 dark:text-warning-200' }}"
                                    >
                                        <x-filament::icon
                                            :icon="$isCritical ? 'heroicon-o-shield-exclamation' : 'heroicon-o-exclamation-circle'"
                                            class="size-3.5"
                                        />
                                        {{ $row['severity']->label() }}
                                    </span>
                                    <span class="text-sm font-medium text-gray-950 dark:text-white">
                                        {{ $row['title'] }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    {{ $row['description'] }}
                                </p>
                            </div>
                            @if ($row['url'] && $row['linkLabel'])
                                <a
                                    wire:navigate href="{{ $row['url'] }}"
                                    class="inline-flex shrink-0 items-center rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-900 dark:text-gray-100 dark:hover:bg-white/5"
                                >
                                    {{ $row['linkLabel'] }}
                                </a>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

