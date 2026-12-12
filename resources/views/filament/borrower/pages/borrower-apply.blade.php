<x-filament-panels::page>
    {{-- The wizard carries its own Submit button on the last step. --}}
    <x-filament-panels::form wire:submit="submit">
        {{ $this->form }}
    </x-filament-panels::form>
</x-filament-panels::page>
