<x-filament-panels::page>
  <div class="max-w-xl space-y-4">
    @if (auth()->user()?->is_demo_account)
      <div class="rounded-lg border border-amber-400 bg-amber-50 dark:bg-amber-950/60 p-4 text-sm text-amber-950 dark:text-amber-100" role="alert">
        <strong>Demo Account Notice:</strong> Local demonstration credentials must replace their default password before continuing into Spinellanka Operations.
      </div>
    @endif

    <form wire:submit="save" class="space-y-4">
      {{ $this->form }}

      <x-filament::button type="submit" color="primary">
        Save new password and continue
      </x-filament::button>
    </form>
  </div>
</x-filament-panels::page>

