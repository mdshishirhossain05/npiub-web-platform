<x-filament-panels::page>
    @php $on = \App\Filament\Pages\WebsiteLaunch::isOn(); @endphp
    <x-filament::section>
        <x-slot name="heading">{{ $on ? 'The launch ceremony is ON' : 'The launch ceremony is off' }}</x-slot>
        <div class="space-y-3 text-sm">
            <p>When it is on, everyone who opens the home page first sees a full-screen invitation with an <strong>Inaugurate</strong> button. Pressing it starts a ten-second countdown, then the new website is revealed.</p>
            <p>If the button is pressed in a browser where you are signed in to this panel, the ceremony switches itself off for everyone afterwards. Otherwise, switch it off here once the inauguration is done.</p>
            <p><a class="text-primary-600 underline" href="{{ url('/') }}" target="_blank" rel="noopener">Open the home page ↗</a></p>
        </div>
        <div class="mt-4">
            @if ($on)
                <x-filament::button color="gray" wire:click="setCeremony(false)" wire:loading.attr="disabled">Switch the ceremony off</x-filament::button>
            @else
                <x-filament::button wire:click="setCeremony(true)" wire:confirm="Show the inauguration screen on the home page to every visitor?" wire:loading.attr="disabled">Switch the ceremony on</x-filament::button>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
