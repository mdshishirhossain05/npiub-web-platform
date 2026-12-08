<x-atlas.layout :title="$page->seoTitle()" :description="$page->seoDescription()">
@php
    $isIndex = $page->slug === 'offices';
    $holder = $isIndex ? null : $page->headPerson;
    $holder?->loadMissing(['media', 'samePerson.media']);
    $staff = $isIndex ? collect() : $page->staffPeople();
    if ($staff instanceof \Illuminate\Database\Eloquent\Collection) {
        $staff->load(['media', 'samePerson.media']);
    }
    $roster = $page->rosterPeople();
    if ($roster instanceof \Illuminate\Database\Eloquent\Collection) {
        $roster->load(['media', 'samePerson.media']);
    }
    $staff = $staff->concat($roster)->reject(fn ($member) => $member->id === $holder?->id)->unique('id')->values();
    $officeLinks = \App\Models\Page::query()->published()->where('menu_group', \App\Models\Page::GROUP_OFFICES)->where('show_in_menu', true)->where('id', '!=', $page->id)->orderBy('sort_order')->orderBy('title')->get(['id','title','slug','excerpt','sort_order']);
    $linked = $page->messagePage;
    $linkedAuthor = $linked?->featurePerson;
    $sameAuthor = $holder && $linkedAuthor && $linkedAuthor->is_active && $holder->canonical()->id === $linkedAuthor->canonical()->id;
    $message = $holder?->home_message;
    if (blank($message) && $linked?->is_published && $sameAuthor) {
        $message = filled($linkedAuthor->home_message) ? $linkedAuthor->home_message : $linked->content;
    }
    $separateMessage = $linked?->is_published && $linkedAuthor?->is_active && !$sameAuthor;
    $body = $page->content;
    $label = $page->eyebrow ?: 'Offices & Administration';
    $kind = 'office';
    $executiveSlugs = ['office-vice-chancellor','office-pro-vc','office-treasurer'];
    $executiveOffice = in_array($page->slug,$executiveSlugs,true);
@endphp
<div class="institution-review institution-office" data-office-page="{{ $page->slug }}">
    <div class="institution-path"><nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span>@unless($isIndex)<a href="/offices">Offices</a><span aria-hidden="true">/</span>@endunless<span aria-current="page">{{ $page->title }}</span></nav></div>
    <header class="office-mast">
        <div><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1>@if(filled($page->excerpt))<p>{{ $page->excerpt }}</p>@endif</div>
        @unless($isIndex)<a class="office-mast-index" href="/offices">All offices <span aria-hidden="true">↗</span></a>@endunless
    </header>
    @if($isIndex)
        @if(filled($body))<section class="office-index-intro institution-prose atlas-rich">{!! $body !!}</section>@endif
        <section class="office-index" aria-label="University offices">
            @foreach(['University leadership' => $officeLinks->whereIn('slug',$executiveSlugs), 'University services' => $officeLinks->whereNotIn('slug',$executiveSlugs)] as $groupTitle => $items)
                @if($items->isNotEmpty())<div class="office-index-group"><h2>{{ $groupTitle }}</h2><div class="institution-index">@foreach($items as $item)<a href="{{ url('/'.$item->slug) }}"><span class="institution-index-id">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span><strong>{{ $item->title }}</strong>@if($item->excerpt)<small>{{ $item->excerpt }}</small>@endif</span><span class="institution-index-arrow" aria-hidden="true">↗</span></a>@endforeach</div></div>@endif
            @endforeach
        </section>
    @else
        <nav class="office-jump" aria-label="On this page">
        @if(filled($body))<a href="#office-overview">Overview <span aria-hidden="true">↓</span></a>@endif
        @if($holder)<a href="#office-leadership">Office head <span aria-hidden="true">↓</span></a>@endif
        @if($holder && filled($message))<a href="#office-message">Message <span aria-hidden="true">↓</span></a>@endif
        @if($staff->isNotEmpty())<a href="#office-team">Officers &amp; staff <span aria-hidden="true">↓</span></a>@endif
        <a href="#office-assistance">Contact &amp; assistance <span aria-hidden="true">↓</span></a>
    </nav>
        <div class="office-workspace"><div class="office-main">
                <div class="office-feature {{ $executiveOffice ? 'office-executive' : '' }} {{ !$holder || blank($body) ? 'office-single' : '' }}">
                @if(filled($body))<section class="office-section office-body" id="office-overview"><div class="office-section-label">Overview</div><h2>About the office</h2><div class="institution-prose atlas-rich">{!! $body !!}</div></section>@endif
                @if($holder)
                    <section class="office-section office-lead-section" id="office-leadership">
                        <h2>Office head</h2>
                        @php $photo = \App\Support\Picture::from($holder,'photo'); @endphp
                        <article class="office-lead">
                            <a class="board-member-photo office-lead-portrait" href="{{ $holder->profileUrl() }}" aria-label="{{ $holder->name }}">@if($photo)<img src="{{ $photo }}" alt="" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($holder->name) }}</span>@endif</a>
                            <div class="office-lead-copy"><span class="institution-eyebrow"><i></i>{{ $holder->position }}</span><h3><a href="{{ $holder->profileUrl() }}">{{ $holder->name }}</a></h3>@if($holder->designation && $holder->designation !== $holder->position)<p>{{ $holder->designation }}</p>@endif
                                @include('pages.atlas.partials.office-contact',['member'=>$holder])
                                <a class="text-link" href="{{ $holder->profileUrl() }}">View profile ↗</a>
                            </div>
                        </article>

                    </section>
                @endif
                </div>
                @if($holder && filled($message))
                    <section class="office-section office-message" id="office-message"><div class="office-message-intro"><div class="office-section-label">Leadership</div><h2>Message from the office head</h2><p>{{ $holder->name }}</p></div><div class="office-message-body"><div class="institution-prose atlas-rich">{!! $message !!}</div>@if($linked?->is_published && $sameAuthor)<a class="text-link" href="{{ url('/'.$linked->slug) }}">Read the original message ↗</a>@endif</div></section>
                @endif
                @if($separateMessage)<section class="office-section"><h2>{{ $linked->title }}</h2><div class="institution-prose atlas-rich">{!! filled($linkedAuthor->home_message) ? $linkedAuthor->home_message : $linked->content !!}</div><a class="text-link" href="{{ url('/'.$linked->slug) }}">{{ $linkedAuthor->name }} · Read message ↗</a></section>@endif
                @if($staff->isNotEmpty())
                    <section class="office-section" id="office-team"><div class="office-section-heading"><h2>Officers &amp; staff</h2><span>{{ $staff->count() }} {{ \Illuminate\Support\Str::plural('member',$staff->count()) }}</span></div>
                        <div class="office-staff">@foreach($staff as $member)
                            @php $photo = \App\Support\Picture::from($member,'photo'); @endphp
                            <article class="office-staff-person">
                                <a class="board-member-photo" href="{{ $member->profileUrl() }}" aria-label="{{ $member->name }}">@if($photo)<img src="{{ $photo }}" alt="" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($member->name) }}</span>@endif</a>
                                <div class="board-member-information"><p>{{ $member->position }}</p><h3><a href="{{ $member->profileUrl() }}">{{ $member->name }}</a></h3>@if($member->designation && $member->designation !== $member->position)<p class="board-member-designation">{{ $member->designation }}</p>@endif @include('pages.atlas.partials.office-contact',['member'=>$member])<a class="text-link" href="{{ $member->profileUrl() }}">View profile ↗</a></div>
                            </article>
                        @endforeach</div>
                    </section>
                @endif
                @if($page->children->isNotEmpty())<section class="office-section"><h2>In this section</h2><div class="institution-index">@foreach($page->children as $item)<a href="{{ url('/'.$item->slug) }}"><span class="institution-index-id">{{ $loop->iteration }}</span><span><strong>{{ $item->title }}</strong><small>{{ $item->excerpt }}</small></span><span class="institution-index-arrow" aria-hidden="true">↗</span></a>@endforeach</div></section>@endif
                <nav id="office-assistance" class="office-help" aria-label="Further assistance"><a href="/contact">Contact the university <span aria-hidden="true">↗</span></a><a href="/administration">Officers &amp; administration <span aria-hidden="true">↗</span></a></nav>
            </div>
        </div>
        <aside class="office-navigation">
            <details><summary>Explore other university offices <span aria-hidden="true">+</span></summary>
            <nav aria-label="University offices"><a href="/offices">All offices <span aria-hidden="true">↗</span></a>@foreach($officeLinks->concat(collect([$page]))->sortBy('sort_order') as $item)<a href="{{ url('/'.$item->slug) }}" @if($item->id===$page->id) aria-current="page" @endif>{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach</nav></details>
        </aside>
    @endif
</div>
</x-atlas.layout>
