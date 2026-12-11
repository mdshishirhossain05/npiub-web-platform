<div class="institution-review institution-section institution-section-{{ $kind }}">
    @include('pages.atlas.partials.institution-path')
    @if($kind === 'convocation')
        <header class="institution-spread">
            <div class="institution-spread-title"><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1>@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif
                <a class="institution-primary-link" href="#section-content">Ceremony information <span aria-hidden="true">↓</span></a>
            </div>
            <figure class="institution-spread-photo"><img src="{{ $banner ?: asset('images/convocation/ceremony.webp') }}" alt="{{ $banner ? $page->title : 'NPIUB first convocation ceremony' }}" fetchpriority="high" decoding="async"><figcaption><span>{{ $banner ? $page->title : 'University archive · First convocation, 2025' }}</span></figcaption></figure>
        </header>
    @else
        @include('pages.atlas.partials.institution-heading')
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
    {{-- Convocation photographs managed in the panel (Pages > Convocation >
         Photos), shown like an album: a wall that opens each one full-screen. --}}
    @php $photos = $kind === 'convocation' ? $page->getMedia('photos') : collect(); @endphp
    @if($photos->isNotEmpty())
        <section class="atlas-pad atlas-album-page institution-photos" aria-labelledby="convocation-photos">
            <h2 id="convocation-photos">Convocation photographs</h2>
            <div class="atlas-photo-wall atlas-gallery-wall" data-atlas-gallery>
            @foreach($photos as $photo)
                @php
                    $full = $photo->hasGeneratedConversion('large') ? $photo->getUrl('large') : $photo->getUrl();
                    $thumb = $photo->hasGeneratedConversion('thumb') ? $photo->getUrl('thumb') : $full;
                    $caption = filled($photo->getCustomProperty('caption')) ? $photo->getCustomProperty('caption') : $page->title.' · photograph '.$loop->iteration;
                    $set = \App\Support\Picture::mediaSrcset($photo, ['thumb', 'large']);
                @endphp
                <a href="{{ $full }}" data-photo-caption="{{ $caption }}"><img src="{{ $thumb }}" @if($set) srcset="{{ $set }}" sizes="(max-width: 640px) 100vw, (max-width: 960px) 50vw, 33vw" @endif alt="{{ $caption }}" loading="lazy" decoding="async"><span>{{ $caption }}</span></a>
            @endforeach
            </div>
        </section>
    @endif
    @include('pages.atlas.partials.institution-related')
</div>
