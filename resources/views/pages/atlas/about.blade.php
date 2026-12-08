<x-atlas.layout :title="$page->seoTitle()" :description="$page->seoDescription()">
@php
    $kind = match($page->slug) {
        'about' => 'overview',
        'vision-mission' => 'purpose',
        'chairmans-message', 'vice-chancellors-message' => 'message',
        'board-of-trustees', 'advisory-body', 'syndicate', 'academic-council' => 'governance',
        'committees' => 'committees',
        'convocation' => 'convocation',
        default => 'overview',
    };
    $person = $kind === 'message' && $page->featurePerson?->is_active ? $page->featurePerson : null;
    $roster = $kind === 'governance' ? $page->rosterPeople() : collect();
    if ($roster instanceof \Illuminate\Database\Eloquent\Collection) {
        $roster->load(['media', 'samePerson.media']);
    }
    $banner = \App\Support\Picture::from($page,'banner');
    $portrait = $person ? \App\Support\Picture::from($person,'photo') : null;
    $related = \App\Models\Page::query()->published()->where('menu_group', \App\Models\Page::GROUP_ABOUT)
        ->where('show_in_menu',true)->where('id','!=',$page->id)->orderBy('sort_order')->orderBy('title')->get(['id','title','slug','excerpt']);
    $content = $kind === 'message' && filled($person?->home_message) ? $person->home_message : $page->content;
    // These three legacy CMS pages contain historical membership tables.
    // Keep the original records intact; the live roster is authoritative.
    if ($roster->isNotEmpty() && in_array($page->slug, ['board-of-trustees', 'advisory-body', 'syndicate'], true)) {
        $content = preg_replace('/<table\b[^>]*>.*?<\/table>/is', '', (string) $content);
    }
    $label = $page->eyebrow ?: match($kind) {
        'overview'=>'The university', 'purpose'=>'Our purpose', 'message'=>'University leadership',
        'governance'=>'University governance', 'committees'=>'Institutional committees', 'convocation'=>'University ceremonies',
    };
@endphp
@if($page->slug === 'about')
<div data-about-page="{{ $page->slug }}" class="atlas-about-overview">@include('pages.atlas.partials.institution-overview')</div>
@elseif($kind === 'governance')
<div data-about-page="{{ $page->slug }}" class="atlas-about-governance">@include('pages.atlas.partials.institution-board')</div>
@elseif($kind === 'message')
<div data-about-page="{{ $page->slug }}" class="atlas-about-message">@include('pages.atlas.partials.institution-message')</div>
@else
<div class="atlas-about atlas-about-{{ $kind }}" data-about-page="{{ $page->slug }}">
    <header class="about-mast {{ $banner && !in_array($kind, ['message', 'governance', 'committees'], true) ? 'about-mast-photo' : 'about-mast-text' }}">
        <div class="about-mast-copy">
            <nav class="atlas-breadcrumb" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span>@if($kind !== 'overview')<a href="/about">About</a><span>/</span>@endif<span aria-current="page">{{ $page->title }}</span></nav>
            <span class="small-tag">{{ $label }}</span>
            <h1>{{ $page->title }}</h1>
            @if(filled($page->excerpt))<p>{{ $page->excerpt }}</p>@endif
            @if($kind === 'convocation')<div class="about-actions"><a class="hero-cta" href="/notices">Latest notices ↗</a><a class="text-link" href="/galleries">Photo albums ↗</a></div>@endif
        </div>
        @if($banner && !in_array($kind, ['message', 'governance', 'committees'], true))
            <figure class="about-mast-image"><img src="{{ $banner }}" alt="{{ $page->title }}" fetchpriority="high" decoding="async"></figure>
        @endif
    </header>
    @if($kind === 'overview')
        <section class="atlas-pad about-overview-body">
            <div class="about-kicker"><span class="small-tag">University profile</span><h2>Our institution</h2><a class="text-link" href="/academics">Explore our academics ↗</a></div>
            <div class="atlas-rich about-editorial">{!! $content !!}</div>
        </section>
        <section class="atlas-pad about-index"><div class="about-index-heading"><span class="small-tag">University information</span><h2>Explore the university.</h2></div>
            <div class="about-index-list">@foreach($related as $item)<a href="{{ url('/'.$item->slug) }}"><span class="about-index-number">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span><strong>{{ $item->title }}</strong>@if($item->excerpt)<small>{{ $item->excerpt }}</small>@endif</span><span aria-hidden="true">↗</span></a>@endforeach</div>
        </section>
    @elseif($kind === 'purpose')
        <section class="atlas-pad about-purpose-body"><div class="about-purpose-reading atlas-rich">{!! $content !!}</div><aside class="about-purpose-nav"><span class="small-tag">Continue exploring</span><a href="/about">About the university ↗</a><a href="/academics">Faculties &amp; programmes ↗</a><a href="/research">Research &amp; publications ↗</a></aside></section>
    @elseif($kind === 'message')
        <section class="atlas-pad about-letter">
            @if($person)
                <aside class="about-letter-person">
                    @if($portrait)<img src="{{ $portrait }}" alt="{{ $person->name }}" decoding="async">@else<div class="about-letter-initials" aria-hidden="true">{{ \App\Support\Initials::of($person->name) }}</div>@endif
                    <h2>{{ $person->name }}</h2><p>{{ $person->designation ?: $person->position }}</p><a class="text-link" href="{{ $person->profileUrl() }}">View profile ↗</a>
                </aside>
            @endif
            <article class="about-letter-text"><span class="small-tag">Message</span><div class="atlas-rich">{!! $content !!}</div></article>
        </section>
    @elseif($kind === 'governance')
        <section class="atlas-pad about-governance-members" aria-labelledby="governance-members">
            <div class="governance-section-heading"><h2 id="governance-members">Membership</h2>@if($roster->isNotEmpty())<span>{{ $roster->count() }} {{ \Illuminate\Support\Str::plural('member', $roster->count()) }}</span>@endif</div>
            @if($roster->isNotEmpty())
                @php
                    $executives = $roster->filter(fn($p) => preg_match('/\\b(chairman|chairperson|chair|chief adviser|chief advisor|president)\\b/i', (string)$p->position) && !preg_match('/\\b(vice|deputy)\\b/i', (string)$p->position));
                    $members = $roster->reject(fn($p) => $executives->contains('id', $p->id));
                @endphp
                @if($executives->isNotEmpty())<div class="governance-executives">@foreach($executives as $member)@include('pages.atlas.partials.governance-person',['member'=>$member,'featured'=>true])@endforeach</div>@endif
                @if($members->isNotEmpty())<div class="governance-directory">@foreach($members as $member)@include('pages.atlas.partials.governance-person',['member'=>$member,'featured'=>false])@endforeach</div>@endif
            @else<p class="governance-empty">Membership information has not been published.</p>@endif
        </section>
        @if(filled($content))<section class="atlas-pad about-governance-intro"><div><span class="small-tag">Governance</span><h2>Role &amp; responsibilities</h2></div><div class="atlas-rich">{!! $content !!}</div></section>@endif
    @elseif($kind === 'committees')
        <section class="atlas-pad about-committee-body"><div class="atlas-rich about-committee-list">{!! $content !!}</div></section>
    @elseif($kind === 'convocation')
        <section class="atlas-pad about-ceremony"><article class="atlas-rich">{!! $content !!}</article><aside class="about-ceremony-links"><span class="small-tag">Ceremony information</span><h2>Plan your visit.</h2><a href="/notices">Registration &amp; announcements ↗</a><a href="/galleries">Convocation photographs ↗</a><a href="/contact">Contact the university ↗</a></aside></section>
    @endif
    @if($kind !== 'overview')
    <nav class="atlas-pad about-related" aria-label="More about NPIUB"><div><span class="small-tag">Explore NPIUB</span><h2>In this section.</h2></div><div class="about-related-links"><a href="/about">About NPIUB ↗</a>@foreach($related->where('slug','!=','about') as $item)<a href="{{ url('/'.$item->slug) }}">{{ $item->title }} ↗</a>@endforeach</div></nav>
    @endif
</div>
@endif
</x-atlas.layout>
