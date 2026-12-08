<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Website workspace</x-slot>
        <x-slot name="description">Choose what you need to update. Only the sections available to your role are shown.</x-slot>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px">
            @forelse ($tasks as $task)
                <a href="{{ $task['url'] }}" class="fi-color fi-color-gray rounded-xl ring-1 ring-gray-950/10 dark:ring-white/15" style="display:flex;flex-direction:column;gap:6px;padding:16px;min-height:108px">
                    <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $task['title'] }}</span>
                    <span class="text-sm text-gray-600 dark:text-gray-300">{{ $task['note'] }}</span>
                    <span class="text-sm font-medium text-primary-600 dark:text-primary-400" style="margin-top:auto">Manage &rarr;</span>
                </a>
            @empty
                <p class="text-sm text-gray-600 dark:text-gray-300">No editing sections are assigned. Contact your administrator if you need access.</p>
            @endforelse
        </div>
        <div style="margin-top:16px">
            <x-filament::button tag="a" href="{{ url('/') }}" target="_blank" rel="noopener" color="gray">View website</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
