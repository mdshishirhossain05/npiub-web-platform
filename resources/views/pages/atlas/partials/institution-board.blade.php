@php
    $executives = $roster->filter(fn($p) => preg_match('/\b(chairman|chairperson|chair|president|chief adviser|chief advisor)\b/i', (string)$p->position) && !preg_match('/\b(vice|deputy)\b/i', (string)$p->position));
    $isBoard = $page->slug === 'board-of-trustees';
    $members = $roster->reject(fn($p) => $executives->contains('id', $p->id));
@endphp
<div class="institution-review institution-board">
    <div class="institution-path"><nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><a href="/about">About</a><span aria-hidden="true">/</span><span aria-current="page">{{ $page->title }}</span></nav><span class="institution-path-label">NPI University of Bangladesh</span></div>
    <header class="board-heading">
        <div><span class="institution-eyebrow"><i></i>{{ $page->eyebrow ?: 'University governance' }}</span><h1>{{ $page->title }}</h1></div>
        <div class="board-heading-intro">@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif<a href="#board-members">{{ $isBoard ? 'Board membership' : 'Membership' }} <span aria-hidden="true">↓</span></a></div>
    </header>
    @if($executives->isNotEmpty())
        <section class="board-leadership" aria-label="{{ $isBoard ? 'Board leadership' : 'Leadership' }}">
            @foreach($executives as $member)
                @php $photo=\App\Support\Picture::from($member,'photo'); @endphp
                <article class="board-chair">
                    <div class="board-chair-photo">@if($photo)<img src="{{ $photo }}" alt="{{ $member->name }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($member->name) }}</span>@endif</div>
                    <div class="board-chair-content"><span class="institution-eyebrow"><i></i>{{ $member->position }}</span><h2>{{ $member->name }}</h2>@if($member->designation && $member->designation!==$member->position)<p>{{ $member->designation }}</p>@endif
                    <div class="board-chair-links"><a href="{{ $member->profileUrl() }}">View profile <span aria-hidden="true">↗</span></a>@if($isBoard && $related->contains('slug','chairmans-message') && preg_match('/\b(chairman|chairperson|chair)\b/i',(string)$member->position))<a href="/chairmans-message">Chairman's message <span aria-hidden="true">↗</span></a>@endif</div>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
    <section id="board-members" class="board-members">
        <div class="board-members-heading"><div><span class="institution-eyebrow"><i></i>University governance</span><h2>{{ $isBoard ? ($executives->isNotEmpty() ? 'Members of the Board' : 'Board membership') : 'Members' }}</h2></div>@if($roster->isNotEmpty())<span class="board-count">{{ $roster->count() }} {{ \Illuminate\Support\Str::plural('member',$roster->count()) }}</span>@endif</div>
        @if($members->isNotEmpty())
            <div id="board-directory-controls"></div>
            <div id="board-member-directory" class="board-portrait-grid">@foreach($members as $member)
                @php $photo=\App\Support\Picture::from($member,'photo'); @endphp
                <article class="board-member" data-member-search="{{ $member->name }} {{ $member->position }} {{ $member->designation }}"><a href="{{ $member->profileUrl() }}" class="board-member-photo" aria-label="{{ $member->name }}">@if($photo)<img src="{{ $photo }}" alt="" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($member->name) }}</span>@endif<span class="board-member-arrow" aria-hidden="true">↗</span></a>
                    <div class="board-member-information">@if($member->position)<p>{{ $member->position }}</p>@endif<h3><a href="{{ $member->profileUrl() }}">{{ $member->name }}</a></h3>@if($member->designation && $member->designation!==$member->position)<p class="board-member-designation">{{ $member->designation }}</p>@endif</div>
                </article>
            @endforeach</div>
        @elseif($roster->isEmpty())<p class="board-empty">Membership information has not been published.</p>@endif
    </section>
    @if(filled($content))<section class="board-mandate"><div><span class="institution-eyebrow"><i></i>Governance</span><h2>Role &amp; responsibilities</h2></div><div class="institution-prose atlas-rich">{!! $content !!}</div></section>@endif
    <nav class="board-related" aria-label="Related governance pages"><h2>Explore governance</h2><div>@foreach($related->whereIn('slug',['board-of-trustees','advisory-body','syndicate','academic-council','committees','chairmans-message']) as $item)<a href="{{ url('/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a>@endforeach</div></nav>
</div>
