@php
    $linkedOffices = \App\Models\Page::query()->published()->where('message_page_id', $page->id)->orderBy('sort_order')->get(['slug','title']);
@endphp
<div class="institution-review institution-message">
    @include('pages.atlas.partials.institution-path')
    @include('pages.atlas.partials.institution-heading')
    <section class="institution-story institution-message-reading">
        @if($person)
        <aside class="institution-message-person">
            <div class="board-member-photo">@if($portrait)<img src="{{ $portrait }}" alt="{{ $person->name }}" fetchpriority="high" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($person->name) }}</span>@endif</div>
            <div class="board-member-information"><p>{{ $person->position }}</p><h2>{{ $person->name }}</h2>@if($person->designation && $person->designation !== $person->position)<p class="board-member-designation">{{ $person->designation }}</p>@endif<div class="institution-message-links"><a class="text-link" href="{{ $person->profileUrl() }}">View profile ↗</a>@foreach($linkedOffices as $office)<a class="text-link" href="{{ url('/'.$office->slug) }}">{{ $office->title }} ↗</a>@endforeach</div></div>
        </aside>
        @endif
        <article class="institution-prose atlas-rich">{!! $content !!}</article>
    </section>
    @include('pages.atlas.partials.institution-related')
</div>
