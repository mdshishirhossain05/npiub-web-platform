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
    // Known generated review fixtures are not actual portraits. Do not show
    // their solid gradient files as photographs in the local/demo environment.
    $officePhoto = static function ($member) {
        if (app()->environment('local','testing')) {
            $media = $member->getFirstMedia('photo') ?: $member->canonical()->getFirstMedia('photo');
            if ($media && preg_match('/^portrait-[1-6]\.jpg$/i', $media->file_name)) {
                return null;
            }
        }
        return \App\Support\Picture::from($member,'photo');
    };
@endphp
<div class="institution-review institution-office" data-office-page="{{ $page->slug }}">
    <div class="office-topline">
        <nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span>@unless($isIndex)<a href="/offices">Offices</a><span aria-hidden="true">/</span>@endunless<span aria-current="page">{{ $page->title }}</span></nav>
        <div id="office-finder-mount"><a class="office-finder-trigger" href="/offices">Find an office ↗</a></div>
    </div>
    <header class="office-title">
        <div class="office-title-copy"><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1>@if(filled($page->excerpt))<p>{{ $page->excerpt }}</p>@endif</div>
        @unless($isIndex)<a class="office-directory-link" href="/offices">All offices <span aria-hidden="true">↗</span></a>@endunless
    </header>
    @if($isIndex)
        @if(filled($body))<section class="office-index-intro institution-prose atlas-rich">{!! $body !!}</section>@endif
        <section class="office-index" aria-label="University offices">
            @foreach(['University leadership' => $officeLinks->whereIn('slug',$executiveSlugs), 'University services' => $officeLinks->whereNotIn('slug',$executiveSlugs)] as $groupTitle => $items)
                @if($items->isNotEmpty())<div class="office-index-group"><div class="office-index-heading"><h2>{{ $groupTitle }}</h2><span>{{ $items->count() }} offices</span></div><div class="office-directory-grid">@foreach($items as $item)<a data-office-option data-office-title="{{ $item->title }}" href="{{ url('/'.$item->slug) }}"><span class="office-directory-number">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><strong>{{ $item->title }}</strong>@if($item->excerpt)<p>{{ $item->excerpt }}</p>@endif<span class="office-directory-arrow" aria-hidden="true">↗</span></a>@endforeach</div></div>@endif
            @endforeach
        </section>
    @else
        <div class="office-dossier {{ $holder ? 'office-dossier-with-head' : '' }}">
            <div class="office-primary-content" aria-label="Office information">
                @if(filled($body) || filled($message) || $separateMessage)
                    <div id="office-reading-tabs">
                        @if($executiveOffice && $holder && filled($message))
                            @include('pages.atlas.partials.office-message-panel')
                        @endif
                        @if(filled($body))<section class="office-document" data-office-tab="overview" data-office-label="Overview"><div class="office-document-label">Overview</div><h2>About the office</h2><div class="institution-prose atlas-rich">{!! $body !!}</div></section>@endif
                        @if(!$executiveOffice && $holder && filled($message))
                            @include('pages.atlas.partials.office-message-panel')
                        @endif
                        @if($separateMessage)<section class="office-document" data-office-tab="linked-message" data-office-label="Message"><div class="office-document-label">Leadership</div><h2>{{ $linked->title }}</h2><div class="institution-prose atlas-rich">{!! filled($linkedAuthor->home_message) ? $linkedAuthor->home_message : $linked->content !!}</div><a class="text-link" href="{{ url('/'.$linked->slug) }}">{{ $linkedAuthor->name }} · Read message ↗</a></section>@endif
                    </div>
                @endif
                @if($page->children->isNotEmpty())<section class="office-document"><h2>In this section</h2><div class="institution-index">@foreach($page->children as $item)<a href="{{ url('/'.$item->slug) }}"><span class="institution-index-id">{{ $loop->iteration }}</span><span><strong>{{ $item->title }}</strong><small>{{ $item->excerpt }}</small></span><span class="institution-index-arrow" aria-hidden="true">↗</span></a>@endforeach</div></section>@endif
            </div>
            @if($holder)<aside class="office-person-rail" aria-label="Office leadership">@include('pages.atlas.partials.office-person-card',['member'=>$holder,'lead'=>true])</aside>@endif
        </div>
        @if($staff->isNotEmpty())
            <section class="office-team" id="office-team"><div class="office-index-heading"><div><span class="institution-eyebrow"><i></i>People</span><h2>Officers &amp; staff</h2></div><span>{{ $staff->count() }} {{ \Illuminate\Support\Str::plural('member',$staff->count()) }}</span></div>
                <div class="office-staff">@foreach($staff as $member)@include('pages.atlas.partials.office-person-card',['member'=>$member,'lead'=>false])@endforeach</div>
            </section>
        @endif
        <div class="office-footer-tools">
            <div><h2>Need assistance?</h2><a href="/contact">Contact the university <span aria-hidden="true">↗</span></a><a href="/administration">Officers &amp; administration <span aria-hidden="true">↗</span></a></div>
            <aside class="office-navigation"><details><summary>Explore other university offices <span aria-hidden="true">+</span></summary><nav aria-label="University offices">@foreach($officeLinks->concat(collect([$page]))->sortBy('sort_order') as $item)<a data-office-option data-office-title="{{ $item->title }}" href="{{ url('/'.$item->slug) }}" @if($item->id===$page->id) aria-current="page" @endif>{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach</nav></details></aside>
        </div>
    @endif
    <div id="office-dialog-root"></div>
</div>
</x-atlas.layout>
