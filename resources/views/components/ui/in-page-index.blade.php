@props(['links' => [], 'label' => 'On this page'])

@if (count($links) > 0)
    <nav class="np-page-index" aria-label="{{ $label }}">
        <p class="np-page-index-label">{{ $label }}</p>
        <ul>
            @foreach ($links as $link)
                <li><a href="#{{ $link['id'] }}">{{ $link['label'] }} <span aria-hidden="true">↘</span></a></li>
            @endforeach
        </ul>
    </nav>
@endif
