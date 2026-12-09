<x-atlas.layout :title="$department->name" :description="$department->seoDescription()">
@php
        $accent = $department->accent();
        $hero = \App\Support\Picture::from($department, 'hero', 'hero');
        $heroSrcset = \App\Support\Picture::srcset($department, 'hero', \App\Models\Department::HERO_WIDTHS);
        $safeIcons = \App\Support\IconChoices::names();
        $deptIcon = in_array($department->icon, $safeIcons, true) ? $department->icon : null;
        $dean = $dean ?? null;

        // The hero states what the department does at the very top. Printing
        // the same sentence again as the lead of "About the Department" a
        // screen later is the repetition the section navigation was cured of.
        $mastheadTookSummary = filled($department->summary);

        // The facts the masthead states instead of a slogan. Every one of them
        // is already in the database; none of it was being shown at the top of
        // the page, where it does the most work.
        $ledger = \App\Support\Masthead::ledger([
            $department->established_year ? 'Established '.$department->established_year : null,
            \App\Support\Masthead::count($programs->count(), 'Programme', 'Programmes'),
            $department->head?->name ? 'Head: '.$department->head->name : null,
        ]);
            $gal = collect();
            foreach ($galleryImages as $img) {
                $large = \App\Support\Picture::from($img, 'image', 'large');
                if (! $large) {
                    continue;
                }
                $gal->push([
                    'large' => $large,
                    'thumb' => \App\Support\Picture::from($img, 'image', 'thumb') ?: $large,
                    'full' => $img->getFirstMediaUrl('image') ?: $large,
                    'cap' => $img->caption ?: $img->title ?: 'Campus life',
                ]);
            }
            $feeItems = collect($department->fee_items ?? [])->filter(fn ($r) => filled($r['description'] ?? null));
            $schGroups = collect($department->scholarship_groups ?? [])->filter(fn ($g) => filled($g['title'] ?? null) || ! empty($g['rows'] ?? []));
            $admContacts = collect($department->admission_contacts ?? [])->filter(fn ($c) => filled($c['name'] ?? null));
            $hasFees = filled($department->fee_intake) && ($feeItems->isNotEmpty() || filled($department->fee_structure));
            $hasSch = $schGroups->isNotEmpty() || filled($department->scholarship_info);
            $showAdm = filled($department->admission_info) || filled($department->eligibility) || $hasFees || $hasSch || $admContacts->isNotEmpty();

        $showDean = (bool) $dean?->is_active;
        $showHead = (bool) $head?->is_active;
        $sameLeader = $showDean && $showHead && $dean->canonical()->id === $head->canonical()->id;
        $facultyMembers = $faculty->reject(fn($member)=>($showHead && $member->id===$head->id)||($showDean && $member->id===$dean->id))->values();
        $facilities = collect($department->facilities ?? [])->filter(fn($item)=>filled($item['title']??null))->values();

        $departmentLinks = collect([
            ['label' => 'Overview', 'id' => 'department-overview', 'show' => filled($department->overview) || filled($department->summary) || ! empty($stats)],
            ['label' => 'Dean', 'id' => 'department-dean', 'show' => $showDean],
            ['label' => 'Head', 'id' => 'department-head', 'show' => $showHead && !$sameLeader],
            ['label' => 'Programmes', 'id' => 'programmes', 'show' => $programs->isNotEmpty()],
            ['label' => 'Faculty', 'id' => 'department-faculty', 'show' => $facultyMembers->isNotEmpty()],
            ['label' => 'Officers & staff', 'id' => 'department-staff', 'show' => $officers->isNotEmpty()],
            ['label' => 'Facilities', 'id' => 'department-facilities', 'show' => $facilities->isNotEmpty()],
            ['label' => 'Gallery', 'id' => 'department-gallery', 'show' => $gal->isNotEmpty()],
            ['label' => 'Notices', 'id' => 'department-notices', 'show' => $notices->isNotEmpty()],
            ['label' => 'Research', 'id' => 'department-research', 'show' => $research->isNotEmpty()],
            ['label' => 'Alumni', 'id' => 'department-alumni', 'show' => $alumni->isNotEmpty()],
            ['label' => 'Admissions', 'id' => 'admission', 'show' => $showAdm],
            ['label' => 'Contact', 'id' => 'department-contact', 'show' => $department->contact_phone || $department->contact_email],
        ])->filter(fn ($link) => $link['show'])->values()->all();
    @endphp
<div class="academic-suite academic-department" data-academic-page="department">
@if($hero)
    <section class="atlas-hero atlas-hero-cinematic department-cinematic-hero" aria-label="{{ $department->name }} featured image">
        <div class="hero-photo-link">
            <img class="hero-image" src="{{ $hero }}" @if($heroSrcset) srcset="{{ $heroSrcset }}" sizes="100vw" @endif alt="{{ $department->name }}" fetchpriority="high" decoding="async">
        </div>
    </section>
@endif
<x-atlas.academic-title :title="$department->name" :label="$department->faculty?->name ?: 'Academics'" :intro="filled($department->overview) ? ($department->summary ?: $department->tagline) : $department->tagline">
    @if($programs->isNotEmpty())<a class="hero-cta" href="#programmes">Explore programmes ↗</a>@endif
</x-atlas.academic-title>
<nav class="academic-content-nav dept-section-navigation" aria-label="Explore this department">
    @php $primarySections=['department-overview','programmes','department-faculty','admission']; $moreSections=collect($departmentLinks)->reject(fn($link)=>in_array($link['id'],$primarySections,true)); @endphp
    @foreach($departmentLinks as $link)@if(in_array($link['id'],$primarySections,true))<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endif @endforeach
    @if($moreSections->isNotEmpty())<details class="dept-more-nav"><summary>More <span aria-hidden="true">+</span></summary><div>@foreach($moreSections as $link)<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endforeach</div></details>@endif
</nav>
<div class="dept-editorial">
    @if($showDean)
        <x-atlas.dept-section id="department-dean" eyebrow="Academic leadership" title="Dean of the Faculty">
            <x-atlas.dept-leader :person="$dean" :role="'Dean, '.($department->faculty?->name ?: 'Faculty').($sameLeader?' · Head of department':'')" :message="$department->show_dean_message ? $department->faculty?->dean_message : null" :second-message="$sameLeader ? $department->head_message : null" :quote="$dean->home_quote"/>
        </x-atlas.dept-section>
    @endif
    @if($showHead && !$sameLeader)
        <x-atlas.dept-section id="department-head" eyebrow="Department leadership" title="Head of the Department">
            <x-atlas.dept-leader :person="$head" role="Head of department" :message="$department->head_message" :quote="$head->home_quote"/>
        </x-atlas.dept-section>
    @endif
    @if(filled($department->overview)||filled($department->summary)||!empty($stats))
        <x-atlas.dept-section id="department-overview" eyebrow="About the department" title="Overview">
            <div class="dept-overview-spread"><div class="dept-prose atlas-rich">@if(filled($department->overview)){!! $department->overview !!}@elseif(filled($department->summary))<p>{{ $department->summary }}</p>@endif</div>
                @if(count($stats))<dl class="dept-fact-ledger">@foreach($stats as $stat)<div><dt>{{ $stat['label'] }}</dt><dd>{{ $stat['value'] }}{{ $stat['suffix']??'' }}</dd></div>@endforeach</dl>@endif
            </div>
        </x-atlas.dept-section>
    @endif
    @if($programs->isNotEmpty())
        <x-atlas.dept-section id="programmes" eyebrow="Study here" title="Programmes offered">
            <div class="dept-programme-ledger">@foreach($programs as $program)
                <article class="dept-programme">
                    <div class="dept-programme-main"><span class="small-tag">{{ $program->levelLabel() }} · {{ $program->degree }}</span><h3><a href="{{ route('programs.show',$program->slug) }}">{{ $program->name }}</a></h3>@if($program->is_admission_open&&(!$program->application_deadline||$program->application_deadline->gte(today())))<span class="atlas-open-label">Admission open</span>@endif</div>
                    <dl class="dept-programme-facts">@if(empty($program->entry_routes))@if($program->duration)<div><dt>Duration</dt><dd>{{ $program->duration }}</dd></div>@endif @if($program->credit_hours)<div><dt>Credits</dt><dd>{{ $program->credit_hours }}</dd></div>@endif @else<div><dt>Entry pathways</dt><dd>{{ count($program->entry_routes) }}</dd></div>@endif</dl>
                    <a class="dept-round-action" href="{{ route('programs.show',$program->slug) }}" aria-label="Explore {{ $program->name }}">↗</a>
                </article>
            @endforeach</div>
        </x-atlas.dept-section>
    @endif
    @if($facultyMembers->isNotEmpty())
        <x-atlas.dept-section id="department-faculty" eyebrow="Meet the team" title="Faculty members">
            <div class="dept-directory" data-dept-directory><div data-dept-search></div><div class="dept-people-register">@foreach($facultyMembers as $member)<x-atlas.dept-person :person="$member"/>@endforeach</div></div><a class="text-link" href="/faculty">All faculty ↗</a>
        </x-atlas.dept-section>
    @endif
    @if($officers->isNotEmpty())
        <x-atlas.dept-section id="department-staff" eyebrow="Our people" title="Officers & staff"><div class="dept-people-register">@foreach($officers as $officer)<x-atlas.dept-person :person="$officer"/>@endforeach</div></x-atlas.dept-section>
    @endif
    @if($facilities->isNotEmpty())
        <x-atlas.dept-section id="department-facilities" eyebrow="On campus" title="Facilities & labs">
            <div class="dept-accordion" data-dept-accordion>@foreach($facilities as $item)<section data-panel-title="{{ $item['title'] }}"><h3>{{ $item['title'] }}</h3><div data-panel-body class="atlas-rich">{!! $item['description']??'' !!}</div></section>@endforeach</div>
        </x-atlas.dept-section>
    @endif
    @if($notices->isNotEmpty())
        <x-atlas.dept-section id="department-notices" eyebrow="Department updates" title="Notices"><div class="dept-notice-list">@foreach($notices as $notice)<a href="{{ url('/notices/'.$notice->slug) }}"><time>{{ $notice->notice_date?->format('d M Y') }}</time><div>@if($notice->isPinned())<span class="small-tag">Important</span>@endif<strong>{{ $notice->title }}</strong></div><span class="dept-round-action" aria-hidden="true">↗</span></a>@endforeach</div><a class="text-link" href="/notices">All notices ↗</a></x-atlas.dept-section>
    @endif
    @if($research->isNotEmpty())
        <x-atlas.dept-section id="department-research" eyebrow="Research & innovation" title="Research & publications"><div class="dept-research-list">@foreach($research as $item)@php $cover=\App\Support\Picture::from($item,'cover','thumb'); @endphp<a href="{{ url('/research/'.$item->slug) }}">@if($cover)<img src="{{ $cover }}" alt="" loading="lazy" decoding="async">@endif<div><small>{{ $item->published_at?->format('d M Y') }}</small><h3>{{ $item->title }}</h3><p>{{ $item->excerpt }}</p><span class="text-link">Read more ↗</span></div></a>@endforeach</div><a class="text-link" href="/research">All research ↗</a></x-atlas.dept-section>
    @endif
    @if($alumni->isNotEmpty())
        <section id="department-alumni" class="dept-home-components dept-alumni-section atlas-pad atlas-alumni">
            <div class="section-top"><div><span class="small-tag">OUR GRADUATES</span><h2>Alumni Spotlight<span class="period">.</span></h2></div><a class="text-link" href="/alumni">All alumni ↗</a></div>
            <div id="dept-alumni-mount"><div class="alumni-stage alumni-duet">@foreach($alumni as $a)<article class="alumni-featured alumni-story-card"><a href="{{ url('/alumni/'.$a->slug) }}" class="alumni-feature-portrait"><img src="{{ $a->getFirstMediaUrl('photo') ?: \App\Support\Crest::at(150) }}" alt="{{ $a->name }}" loading="lazy"></a><div class="alumni-feature-copy">@if($quote=\App\Support\OwnWords::quote($a->testimonial,$a->name))<blockquote>{{ $quote }}</blockquote>@endif<div class="alumni-person"><h3>{{ $a->name }}</h3><p>{{ $a->designation ?: $a->current_position }}</p></div><a class="alumni-story-link" href="{{ url('/alumni/'.$a->slug) }}">Read profile ↗</a></div></article>@endforeach</div></div>
            <script type="application/json" id="dept-alumni-data">{!! json_encode(['crest'=>\App\Support\Crest::at(150),'items'=>$alumni->map(fn($a)=>['name'=>$a->name,'role'=>$a->designation?:$a->current_position,'photo'=>$a->getFirstMediaUrl('photo')?:null,'quote'=>\App\Support\OwnWords::quote($a->testimonial,$a->name),'url'=>url('/alumni/'.$a->slug),'department'=>$department->name,'batch'=>$a->batch?'Batch '.$a->batch:($a->graduation_year?'Class of '.$a->graduation_year:''),'featured'=>$a->is_featured])->values()->all()], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
        </section>
    @endif
    @if($gal->isNotEmpty())
        <div id="department-gallery" class="dept-home-components dept-gallery-section">
            <div id="dept-gallery-mount"><section class="dept-section"><h2>Department moments</h2><div class="dept-gallery-fallback">@foreach($gal as $g)<a href="{{ $g['full'] }}"><img src="{{ $g['thumb'] }}" alt="{{ $g['cap'] }}" loading="lazy"><span>{{ $g['cap'] }}</span></a>@endforeach</div></section></div>
            <script type="application/json" id="dept-gallery-data">{!! json_encode(['items'=>$gal->map(fn($g)=>['title'=>$g['cap'],'image'=>$g['large'],'thumbnail'=>$g['thumb'],'original'=>$g['full'],'url'=>$g['full'],'note'=>$department->name])->values()->all(),'department'=>$department->short_name?:$department->name], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
        </div>
    @endif
    @if($showAdm)
        <x-atlas.dept-section id="admission" eyebrow="Join us" title="Admission information" tone="soft">
            <div class="dept-admission-spread"><div class="dept-accordion" data-dept-accordion>
                @if(filled($department->admission_info))<section data-panel-title="Admission overview"><h3>Admission overview</h3><div data-panel-body class="atlas-rich">{!! $department->admission_info !!}</div></section>@endif
                @if(filled($department->eligibility))<section data-panel-title="Eligibility requirements"><h3>Eligibility requirements</h3><div data-panel-body class="atlas-rich">{!! $department->eligibility !!}</div></section>@endif
                @if($hasFees)<section data-panel-title="Tuition & fees"><h3>Tuition & fees · {{ $department->fee_intake }}</h3><div data-panel-body><p>{{ $department->fee_intake }}</p><x-atlas.fee-table :department="$department"/></div></section>@endif
                @if($hasSch)<section data-panel-title="Scholarship opportunities"><h3>Scholarship opportunities</h3><div data-panel-body><x-atlas.fee-table :department="$department" :scholarships="true"/></div></section>@endif
            </div><div class="dept-admission-aside"><h3>Apply to NPIUB</h3><a class="hero-cta" href="/admissions">Apply for admission ↗</a>@if($admContacts->isNotEmpty())<h4>Admission enquiries</h4>@foreach($admContacts as $c)<div class="dept-admission-contact"><strong>{{ $c['name'] }}</strong><p>{{ $c['role']??'' }}</p>@if(filled($c['phone']??null))<a href="{{ \App\Support\Dial::tel($c['phone']) }}">{{ $c['phone'] }}</a>@endif</div>@endforeach @endif</div></div>
        </x-atlas.dept-section>
    @endif
    @if($department->contact_phone||$department->contact_email)
        <x-atlas.dept-section id="department-contact" eyebrow="Get in touch" title="Department contact"><div class="dept-contact-strip">@if($department->contact_phone)<div><small>Telephone</small><a href="{{ \App\Support\Dial::tel($department->contact_phone) }}">{{ $department->contact_phone }}</a></div>@endif @if($department->contact_email)<div><small>Email</small><a href="{{ \App\Support\Dial::mailto($department->contact_email) }}">{{ $department->contact_email }}</a></div>@endif</div></x-atlas.dept-section>
    @endif
</div>
</div></x-atlas.layout>
