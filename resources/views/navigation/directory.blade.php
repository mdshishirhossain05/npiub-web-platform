<x-layouts.app title="Site directory — NPI University of Bangladesh">
    <x-ui.page-hero title="Site directory" :breadcrumbs="[['label' => 'Site directory']]" />
    <div class="wrap page directory">
        @foreach (\App\Models\MenuItem::tree('primary') as $menu)
            <section id="menu-{{ $loop->iteration }}">
                <h2>@if ($menu['url'] !== '#')<a href="{{ $menu['url'] }}">{{ $menu['label'] }}</a>@else{{ $menu['label'] }}@endif</h2>
                <div class="directory-items">
                    @foreach ($menu['items'] ?? [] as $item)
                        @if (! empty($item['heading']))
                            <h3>{{ $item['heading'] }}</h3>
                        @elseif (isset($item['url']))
                            <a href="{{ $item['url'] }}" @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach
        <section><h2>University services</h2><div class="directory-items">
            @foreach (\App\Models\MenuItem::tree('topbar') as $item)
                <a href="{{ $item['url'] }}" @if (! empty($item['target']))target="{{ $item['target'] }}" rel="noopener"@endif>{{ $item['label'] }}</a>
            @endforeach
        </div></section>
    </div>
</x-layouts.app>
