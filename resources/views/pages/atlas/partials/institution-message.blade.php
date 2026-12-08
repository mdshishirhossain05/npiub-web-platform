@php
    $linkedOffices = \App\Models\Page::query()->published()->where('message_page_id', $page->id)->orderBy('sort_order')->get(['slug','title']);
@endphp
<div class="institution-review institution-message">
    <div class="institution-path"><nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><a href="/about">About</a><span aria-hidden="true">/</span><span aria-current="page">{{ $page->title }}</span></nav></div>
    <header class="board-heading">
        <div><span class="institution-eyebrow"><i></i>{{ $page->eyebrow ?: 'University leadership' }}</span><h1>{{ $page->title }}</h1></div>
        @if($page->excerpt)<div class="board-heading-intro"><p>{{ $page->excerpt }}</p></div>@endif
    </header>
    <section class="institution-story institution-message-reading">
        @if($person)
        <aside class="institution-message-person">
            <div class="board-member-photo">@if($portrait)<img src="{{ $portrait }}" alt="{{ $person->name }}" fetchpriority="high" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($person->name) }}</span>@endif</div>
            <div class="board-member-information"><p>{{ $person->position }}</p><h2>{{ $person->name }}</h2>@if($person->designation && $person->designation !== $person->position)<p class="board-member-designation">{{ $person->designation }}</p>@endif<div class="institution-message-links"><a class="text-link" href="{{ $person->profileUrl() }}">View profile ↗</a>@foreach($linkedOffices as $office)<a class="text-link" href="{{ url('/'.$office->slug) }}">{{ $office->title }} ↗</a>@endforeach</div></div>
        </aside>
        @endif
        <article class="institution-prose atlas-rich">{!! $content !!}</article>
    </section>
    <nav class="board-related" aria-label="Related university pages"><h2>University leadership</h2><div>@foreach($related->whereIn('slug',['about','board-of-trustees','advisory-body','syndicate','academic-council']) as $item)<a href="{{ url('/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach</div></nav>
</div>
