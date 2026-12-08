<div class="institution-review institution-overview">
    @include('pages.atlas.partials.institution-path')
    <header class="institution-spread">
        <div class="institution-spread-title"><span class="institution-eyebrow"><i></i>{{ $page->eyebrow ?: 'About the university' }}</span><h1>{{ $page->title }}</h1>@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
            <a class="institution-primary-link" href="#institution-profile">Discover our institution <span aria-hidden="true">↓</span></a>
        </div>
        <figure class="institution-spread-photo">
            <img src="{{ $banner ?: asset('images/convocation/ceremony.webp') }}" alt="{{ $banner ? $page->title : 'NPIUB first convocation ceremony' }}" fetchpriority="high" decoding="async">
            <figcaption><span>{{ $banner ? $page->title : 'From the university archive' }}</span>@unless($banner)<span>First convocation · 2025</span>@endunless</figcaption>
        </figure>
    </header>
    <div class="institution-rule"><span>University profile</span><span aria-hidden="true"></span><a href="/galleries">Explore our campus life <span aria-hidden="true">↗</span></a></div>
    <section id="institution-profile" class="institution-story">
        <aside class="institution-story-rail"><span class="institution-eyebrow"><i></i>Institution</span><h2>Our university</h2><nav aria-label="Related university information">
            @if($related->isNotEmpty())<a href="#institution-explore">Explore university information <span aria-hidden="true">↓</span></a>@endif
            <a href="/academics">Academic programmes <span aria-hidden="true">↗</span></a>
        </nav></aside>
        <article class="institution-prose atlas-rich">{!! $content !!}</article>
    </section>
    @if($related->isNotEmpty())
        <section id="institution-explore" class="institution-explore">
            <div class="institution-explore-head"><span class="institution-eyebrow"><i></i>About NPIUB</span><h2>More about the university</h2></div>
            <div class="institution-index">
                @foreach($related as $item)
                    <a href="{{ url('/'.$item->slug) }}"><span class="institution-index-id">{{ str_pad((string)$loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span><strong>{{ $item->title }}</strong>@if($item->excerpt)<small>{{ $item->excerpt }}</small>@endif</span><span class="institution-index-arrow" aria-hidden="true">↗</span></a>
                @endforeach
            </div>
        </section>
    @endif
</div>
