<x-filament-panels::page>
    @php $offline = (string) \App\Models\SiteSetting::get('availability', 'offline', '0') === '1'; @endphp
    <x-filament::section>
        <x-slot name="heading">{{ $offline ? 'Maintenance mode is on' : 'Website is online' }}</x-slot>
        <p>During maintenance, visitors see a temporary closure message. You can sign in to this panel at any time to reopen the website.</p>
        <div class="mt-4">
        @if ($offline)
            <x-filament::button wire:click="setOffline(false)" wire:loading.attr="disabled">Reopen website</x-filament::button>
        @else
            <x-filament::button color="warning" wire:click="setOffline(true)" wire:confirm="Show the maintenance message to visitors?" wire:loading.attr="disabled">Enable maintenance mode</x-filament::button>
        @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
