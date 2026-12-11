{{-- $body is the name of the body this roster belongs to. It is accepted
     and no longer printed: the spotlight used to put it under the head's
     post, but this roster only ever appears on that body's own page, under
     a heading that already says it, so the card read "Chief Advisor ·
     Advisory Body" on the page titled Advisory Body. The owner asked why it
     was there. It once printed "Board of Trustees" whatever the roster was,
     which is the fault that made it a parameter; leaving it out cannot
     bring that back. --}}
@props(['people', 'body' => null])

@php
    // Rank the governance roles so the hierarchy is clear: chairman first, then
    // the executive (vice-chairs, secretary, treasurer), then ordinary members.
    // "Chairman" was the only word that earned the spotlight, which was true
    // while the trustees were the only roster that had one. The Advisory Body
    // is led by a Chief Advisor, that word is not "chairman", and so the page
    // drew no spotlight at all: Engr. Md. Shamsur Rahman, Chief Advisor, was
    // listed as the first of seven equal cards under "Honorable Members".
    //
    // Both spellings, because the site uses both — the person type is
    // "adviser" and the posts read "Advisor".
    $rank = function ($position) {
        $p = \Illuminate\Support\Str::lower((string) $position);
        $leads = (str_contains($p, 'chairman') || str_contains($p, 'advisor') || str_contains($p, 'adviser'))
            && str_contains($p, 'chief');

        return match (true) {
            $leads => 0,
            str_contains($p, 'chairman') && ! str_contains($p, 'vice') => 0,
            str_contains($p, 'vice') && str_contains($p, 'chairman') => 1,
            str_contains($p, 'secretary') => 2,
            str_contains($p, 'treasurer') => 3,
            default => 4,
        };
    };

    $initials = fn ($name) => \App\Support\Initials::of($name);

    // Every row keeps the panel's order inside it: $people arrives sorted by
    // priority, then name (Page::rosterPeople).
    $people = $people->values();

    // A row chosen in the panel is final. Only people left on Automatic
    // (roster_row null) are placed by the rules below.
    $chosen = fn (string $row) => $people->filter(fn ($m) => $m->roster_row === $row)->values();
    $auto = $people->filter(fn ($m) => blank($m->roster_row))->values();

    // Only the Board of Trustees has an executive tier by rule. On the
    // Academic Council and the Syndicate the Secretary is the Member
    // Secretary, listed last by convention, and the rule lifted him into the
    // row under the chairman over the panel's order.
    $isBoard = $people->first()?->type === \App\Models\Person::TYPE_TRUSTEE;

    // The top card: whoever the panel put there, else the first person on
    // Automatic whose post ranks as the head.
    $heads = $chosen('head');
    if ($heads->isEmpty()) {
        $auto_head = $auto->first(fn ($m) => $rank($m->position) === 0);
        $heads = $auto_head ? collect([$auto_head]) : collect();
        $auto = $auto->reject(fn ($m) => $auto_head && $m->is($auto_head))->values();
    }
    $chair = $heads->first();

    $exec = $chosen('second');
    if ($isBoard) {
        $ruled = $auto->filter(fn ($m) => $rank($m->position) >= 1 && $rank($m->position) < 4);
        $exec = $people->filter(fn ($m) => $exec->contains($m) || $ruled->contains($m))->values();
        $auto = $auto->reject(fn ($m) => $ruled->contains($m))->values();
    }

    $last = $chosen('last');
    $members = $people->filter(fn ($m) => $m->roster_row === 'members' || $auto->contains($m))->values();
@endphp

@if ($people->isNotEmpty())
    <div class="not-prose roster">
        {{-- The head of the body, alone and centred above everyone else — the
             same card the department page gives its dean above the faculty,
             at the owner's request, so the two read as one hand. More than one
             only if the panel puts more than one there. --}}
        @foreach ($heads as $chair)
            @php $cp = \App\Support\Picture::from($chair, 'photo', 'thumb'); @endphp
            <div class="tchair group">
                <img loading="lazy" decoding="async" class="tchair-crest" src="{{ \App\Support\Crest::at(150) }}" alt="" aria-hidden="true">
                <div class="tchair-portrait">
                    <span class="tchair-ini">{{ $initials($chair->name) ?: '·' }}</span>
                    @if ($cp)<img src="{{ $cp }}" alt="{{ $chair->name }}" onerror="this.remove()">@endif
                </div>
                <span class="tchair-rule" aria-hidden="true"></span>
                <div class="tchair-body">
                    <span class="tchair-kicker">{{ $chair->position }}</span>
                    <h3 class="tchair-name"><a href="{{ $chair->profileUrl() }}" class="pcard-cover">{{ $chair->name }}</a></h3>
                    @php $cq = \Illuminate\Support\Str::of((string) $chair->home_quote)->squish()->limit(150); @endphp
                    @if (filled((string) $cq))
                        <p class="tchair-quote">{{ $cq }}</p>
                    @endif
                    <x-cards.contact-icons :person="$chair" align="center" />
                </div>
            </div>
        @endforeach

        {{-- Executive committee --}}
        @if ($exec->isNotEmpty())
            <div class="roster-grid roster-exec">
                @foreach ($exec as $m)
                    <x-cards.roster-card :person="$m" :initials="$initials" />
                @endforeach
            </div>
        @endif

        {{-- Members --}}
        @if ($members->isNotEmpty())
            @if ($heads->isNotEmpty() || $exec->isNotEmpty())
                {{-- "Members" is right for a board and wrong for the Advisory
                     Body, where the people under the Chief Advisor are
                     advisers rather than members of anything. --}}
                @php
                    $membersLabel = $people->first()?->type === \App\Models\Person::TYPE_ADVISER
                        ? 'Advisors'
                        : 'Members';
                @endphp
                <div class="roster-head"><span class="roster-label">{{ $membersLabel }}</span><span class="roster-rule"></span></div>
            @endif
            <div class="roster-grid roster-members">
                @foreach ($members as $m)
                    <x-cards.roster-card :person="$m" :initials="$initials" />
                @endforeach
            </div>
        @endif

        {{-- The last row, alone and centred under everyone else: where the
             panel puts the Member Secretary, who closes the list by
             convention, as the head opens it. --}}
        @if ($last->isNotEmpty())
            <div class="roster-last">
                @foreach ($last as $m)
                    <x-cards.roster-card :person="$m" :initials="$initials" />
                @endforeach
            </div>
        @endif
    </div>
@endif
