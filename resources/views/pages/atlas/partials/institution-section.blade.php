<div class="institution-review institution-section institution-section-{{ $kind }}">
    <div class="institution-path"><nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><a href="/about">About</a><span aria-hidden="true">/</span><span aria-current="page">{{ $page->title }}</span></nav></div>
    @if($kind === 'convocation')
        <header class="institution-spread">
            <div class="institution-spread-title"><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1>@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
                <a class="institution-primary-link" href="#section-content">Ceremony information <span aria-hidden="true">↓</span></a>
            </div>
            <figure class="institution-spread-photo"><img src="{{ $banner ?: asset('images/convocation/ceremony.webp') }}" alt="{{ $banner ? $page->title : 'NPIUB first convocation ceremony' }}" fetchpriority="high" decoding="async"><figcaption><span>{{ $banner ? $page->title : 'University archive · First convocation, 2025' }}</span></figcaption></figure>
        </header>
    @else
        <header class="board-heading"><div><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1></div>@if($page->excerpt)<div class="board-heading-intro"><p>{{ $page->excerpt }}</p></div>@endif</header>
    @endif
    @if($kind === 'purpose' && $banner)<figure class="institution-purpose-photo"><img src="{{ $banner }}" alt="{{ $page->title }}" decoding="async"></figure>@endif
    <section id="section-content" class="institution-story institution-section-reading">
        <aside class="institution-story-rail">
            <span class="institution-eyebrow"><i></i>{{ $kind === 'purpose' ? 'Institution' : ($kind === 'committees' ? 'Governance' : 'Graduation') }}</span>
            <h2>{{ $kind === 'purpose' ? 'Our purpose' : ($kind === 'committees' ? 'University governance' : 'Ceremony information') }}</h2>
            <nav aria-label="Related information">
            @if($kind === 'convocation')
                <a href="/notices">Notices &amp; announcements <span aria-hidden="true">↗</span></a><a href="/galleries">University photo albums <span aria-hidden="true">↗</span></a><a href="/contact">Contact the university <span aria-hidden="true">↗</span></a>
            @elseif($kind === 'committees')
                @foreach($related->whereIn('slug',['board-of-trustees','syndicate','academic-council','advisory-body']) as $item)<a href="{{ url('/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach
            @else
                <a href="/about">About NPIUB <span aria-hidden="true">↗</span></a><a href="/academics">Academic programmes <span aria-hidden="true">↗</span></a><a href="/research">Research <span aria-hidden="true">↗</span></a>
            @endif
            </nav>
        </aside>
        <article class="institution-prose atlas-rich {{ $kind === 'committees' ? 'institution-committee-list' : '' }}">{!! $content !!}</article>
    </section>
    <nav class="board-related" aria-label="More about NPIUB"><h2>Explore the university</h2><div><a href="/about">About NPIUB <span aria-hidden="true">↗</span></a>@foreach($related->where('slug','!=','about') as $item)<a href="{{ url('/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach</div></nav>
</div>
