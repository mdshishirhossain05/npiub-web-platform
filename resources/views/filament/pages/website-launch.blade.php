<x-filament-panels::page>
    @php $on = \App\Filament\Pages\WebsiteLaunch::isOn(); @endphp
    <x-filament::section>
        <x-slot name="heading">{{ $on ? 'The launch ceremony is ON' : 'The launch ceremony is off' }}</x-slot>
        <div class="space-y-3 text-sm">
            <p>While it is on, visitors see a waiting screen with no button. Only the ceremony computer sees the home page with the <strong>Inaugurate</strong> button. Pressing it starts a ten-second countdown; when it ends, the site opens for everyone and every waiting screen opens the site by itself.</p>
            <p>The ceremony computer is either a browser signed in to this panel as the owner, or the one browser that opened the private ceremony link below.</p>
        </div>
        <div class="mt-4 flex flex-wrap gap-3">
            @if ($on)
                <x-filament::button color="gray" wire:click="setCeremony(false)" wire:confirm="Open the site for everyone now?" wire:loading.attr="disabled">Switch the ceremony off (open the site)</x-filament::button>
            @else
                <x-filament::button wire:click="setCeremony(true)" wire:confirm="Put every visitor on the waiting screen until the inauguration?" wire:loading.attr="disabled">Switch the ceremony on</x-filament::button>
            @endif
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Private ceremony link (no sign-in needed)</x-slot>
        <div class="space-y-3 text-sm">
            <p>Open this link once on the ceremony computer. That browser then shows the Inaugurate button. Do not share it: anyone with the link could inaugurate the site. Making a new link cancels the old one.</p>
            @if ($ceremonyLink)
                <div class="rounded-lg border border-gray-300 p-3 font-mono text-xs break-all select-all dark:border-gray-600">{{ $ceremonyLink }}</div>
                <p class="text-gray-500">Shown only now. Copy it, or open it on the ceremony computer.</p>
            @endif
        </div>
        <div class="mt-4">
            <x-filament::button color="primary" wire:click="makeCeremonyLink" wire:loading.attr="disabled">Make a ceremony link</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
