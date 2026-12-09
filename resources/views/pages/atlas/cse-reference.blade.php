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
            ['label' => 'Overview', 'id' => 'department-overview', 'show' => filled($department->overview) || filled($department->summary) || ! empty($stats) || $department->established_year],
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
<div class="academic-suite academic-department cse-reference" data-reference="cse" data-academic-page="department">
@if($hero)
    <section class="atlas-hero atlas-hero-cinematic department-cinematic-hero" aria-label="{{ $department->name }} featured image">
        <div class="hero-photo-link">
            <img class="hero-image" src="{{ $hero }}" @if($heroSrcset) srcset="{{ $heroSrcset }}" sizes="100vw" @endif alt="{{ $department->name }}" fetchpriority="high" decoding="async">
        </div>
    </section>
@endif
<x-atlas.academic-title :title="$department->name" :label="$department->faculty?->name ?: 'Academics'" :intro="$department->tagline">
    @if($programs->isNotEmpty())<a class="hero-cta" href="#programmes">Explore programmes ↗</a>@endif
</x-atlas.academic-title>
<nav class="academic-content-nav dept-section-navigation" aria-label="Explore this department">
    @php $primarySections=['department-overview','programmes','department-faculty','admission']; $moreSections=collect($departmentLinks)->reject(fn($link)=>in_array($link['id'],$primarySections,true)); @endphp
    @foreach($departmentLinks as $link)@if(in_array($link['id'],$primarySections,true))<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endif @endforeach
    @if($moreSections->isNotEmpty())<details class="dept-more-nav"><summary>More <span aria-hidden="true">+</span></summary><div>@foreach($moreSections as $link)<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endforeach</div></details>@endif
</nav>
<div class="dept-editorial cse-chapters">
    @if(filled($department->overview)||filled($department->summary)||!empty($stats)||$department->established_year)
    <section class="cse-chapter cse-introduction" id="department-overview">
        <div class="cse-intro-copy">
            <h2>About the department</h2>
            @if(filled($department->overview))<div class="atlas-rich cse-prose">{!! $department->overview !!}</div>@elseif(filled($department->summary))<div class="cse-prose"><p>{{ $department->summary }}</p></div>@endif
        </div>
        @php
            $facts = collect($stats)->filter(fn($stat)=>filled($stat['label']??null)&&filled($stat['value']??null));
            if($department->established_year && !$facts->contains(fn($stat)=>in_array(strtolower(trim($stat['label'])),['established','founded'],true))) {
                $facts->prepend(['value'=>$department->established_year,'label'=>'Established']);
            }
        @endphp
        @if($facts->isNotEmpty())
        <dl class="cse-facts" aria-label="Department at a glance">
            @foreach($facts as $fact)<div><dd>{{ $fact['value'] }}{{ $fact['suffix']??'' }}</dd><dt>{{ $fact['label'] }}</dt></div>@endforeach
        </dl>
        @endif
    </section>
    @endif

    @if($showDean||$showHead)
    <section class="cse-chapter cse-leadership" aria-labelledby="cse-leadership-title">
        <h2 id="cse-leadership-title">Academic leadership</h2>
        <div class="cse-leadership-list">
            @if($showDean)
                <x-atlas.cse-leader id="department-dean" :person="$dean" heading="Dean of the Faculty" :role="$department->faculty?->name ?: 'Faculty'" :message="$department->show_dean_message ? $department->faculty?->dean_message : null" :second-message="$sameLeader ? $department->head_message : null" :also-head="$sameLeader" :quote="$dean->home_quote"/>
            @endif
            @if($showHead&&!$sameLeader)
                <x-atlas.cse-leader id="department-head" :person="$head" heading="Head of the Department" :role="$department->name" :message="$department->head_message" :quote="$head->home_quote"/>
            @endif
        </div>
    </section>
    @endif

    @if($programs->isNotEmpty())
    <section class="cse-study" id="programmes" aria-labelledby="cse-study-title">
        <div class="cse-study-inner">
            <div class="cse-study-heading"><h2 id="cse-study-title">Study with us</h2><p>Explore the degree programmes offered by the department.</p></div>
            <div class="cse-study-list">
                @foreach($programs as $program)
                <article class="cse-degree">
                    <div class="cse-degree-name"><p>{{ $program->levelLabel() }}@if(filled($program->degree)) · {{ $program->degree }}@endif</p><h3><a href="{{ route('programs.show',$program->slug) }}">{{ $program->name }}</a></h3>
                        @if($program->is_admission_open&&(!$program->application_deadline||$program->application_deadline->gte(today())))<span class="cse-open"><i aria-hidden="true"></i>Admission open</span>@endif
                    </div>
                    <dl class="cse-degree-facts">
                        @if(empty($program->entry_routes))
                            @if($program->duration)<div><dt>Duration</dt><dd>{{ $program->duration }}</dd></div>@endif
                            @if($program->credit_hours)<div><dt>Credits</dt><dd>{{ $program->credit_hours }}</dd></div>@endif
                        @else<div><dt>Entry pathways</dt><dd>{{ count($program->entry_routes) }}</dd></div>@endif
                    </dl>
                    <a class="cse-study-link" href="{{ route('programs.show',$program->slug) }}" aria-label="Explore {{ $program->name }}">Programme details <span aria-hidden="true">↗</span></a>
                </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if($facultyMembers->isNotEmpty()||$officers->isNotEmpty())
    <section class="cse-chapter cse-people" aria-labelledby="cse-people-title">
        <div class="cse-heading-line"><h2 id="cse-people-title">Our people</h2><a class="text-link" href="/faculty">University faculty directory ↗</a></div>
        @if($facultyMembers->isNotEmpty())
        <section id="department-faculty" class="cse-people-group">
            <h3 class="cse-group-title">Faculty members</h3>
            <div class="cse-directory" data-dept-directory>
                @if($facultyMembers->count()>4)<div data-dept-search></div>@endif
                <div class="cse-people-grid">@foreach($facultyMembers as $member)<x-atlas.cse-person :person="$member"/>@endforeach</div>
            </div>
        </section>
        @endif
        @if($officers->isNotEmpty())
        <section id="department-staff" class="cse-people-group"><h3 class="cse-group-title">Officers &amp; staff</h3><div class="cse-people-grid cse-staff-grid">@foreach($officers as $officer)<x-atlas.cse-person :person="$officer"/>@endforeach</div></section>
        @endif
    </section>
    @endif

    @if($facilities->isNotEmpty())
    <section class="cse-chapter cse-resource-spread" id="department-facilities">
        <div><h2>Facilities &amp; labs</h2></div>
        <div class="dept-accordion cse-resource-accordion" data-dept-accordion>
            @foreach($facilities as $item)<section data-panel-title="{{ $item['title'] }}"><h3>{{ $item['title'] }}</h3><div data-panel-body class="atlas-rich">{!! $item['description']??'' !!}</div></section>@endforeach
        </div>
    </section>
    @endif

    @if($notices->isNotEmpty()||$research->isNotEmpty())
    <div class="cse-chapter cse-updates {{ $notices->isNotEmpty()&&$research->isNotEmpty() ? 'cse-updates-duet' : '' }}">
        @if($notices->isNotEmpty())
        <section id="department-notices">
            <div class="cse-heading-line"><h2>Notices</h2><a class="text-link" href="/notices">All notices ↗</a></div>
            <div class="cse-notice-list">@foreach($notices as $notice)
                <a href="{{ url('/notices/'.$notice->slug) }}"><time>{{ $notice->notice_date?->format('d M Y') }}</time><span>@if($notice->isPinned())<small>Important</small>@endif<strong>{{ $notice->title }}</strong></span><span aria-hidden="true">↗</span></a>
            @endforeach</div>
        </section>
        @endif
        @if($research->isNotEmpty())
        <section id="department-research">
            <div class="cse-heading-line"><h2>Research &amp; publications</h2><a class="text-link" href="/research">All research ↗</a></div>
            <div class="cse-publication-list">@foreach($research as $item)<article><time>{{ $item->published_at?->format('d M Y') }}</time><h3><a href="{{ url('/research/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a></h3>@if(filled($item->excerpt))<p>{{ $item->excerpt }}</p>@endif</article>@endforeach</div>
        </section>
        @endif
    </div>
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
    <section class="cse-chapter cse-admission" id="admission">
        <div class="cse-admission-heading"><h2>Admission information</h2><a class="cse-apply" href="/admissions">Apply for admission <span aria-hidden="true">↗</span></a>
            @if($admContacts->isNotEmpty())<div class="cse-enquiries"><h3>Admission enquiries</h3>@foreach($admContacts as $c)<div><strong>{{ $c['name'] }}</strong>@if(filled($c['role']??null))<p>{{ $c['role'] }}</p>@endif @if(filled($c['phone']??null))<a href="{{ \App\Support\Dial::tel($c['phone']) }}">{{ $c['phone'] }}</a>@endif</div>@endforeach</div>@endif
        </div>
        <div class="dept-accordion cse-resource-accordion" data-dept-accordion>
            @if(filled($department->admission_info))<section data-panel-title="Admission overview"><h3>Admission overview</h3><div data-panel-body class="atlas-rich">{!! $department->admission_info !!}</div></section>@endif
            @if(filled($department->eligibility))<section data-panel-title="Eligibility requirements"><h3>Eligibility requirements</h3><div data-panel-body class="atlas-rich">{!! $department->eligibility !!}</div></section>@endif
            @if($hasFees)<section data-panel-title="Tuition & fees"><h3>Tuition &amp; fees · {{ $department->fee_intake }}</h3><div data-panel-body><p>{{ $department->fee_intake }}</p><x-atlas.fee-table :department="$department"/></div></section>@endif
            @if($hasSch)<section data-panel-title="Scholarship opportunities"><h3>Scholarship opportunities</h3><div data-panel-body><x-atlas.fee-table :department="$department" :scholarships="true"/></div></section>@endif
        </div>
    </section>
    @endif
    @if($department->contact_phone||$department->contact_email)
    <section class="cse-contact" id="department-contact"><h2>Department contact</h2><div>@if($department->contact_phone)<a href="{{ \App\Support\Dial::tel($department->contact_phone) }}"><small>Telephone</small><strong>{{ $department->contact_phone }}</strong></a>@endif @if($department->contact_email)<a href="{{ \App\Support\Dial::mailto($department->contact_email) }}"><small>Email</small><strong>{{ $department->contact_email }}</strong></a>@endif</div></section>
    @endif
</div>
</div></x-atlas.layout>
