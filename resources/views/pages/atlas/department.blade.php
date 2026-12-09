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
        // The Dean and Head are separate offices, even when one person holds both.
        $showDeanMessage = $showDean && (bool) $department->show_dean_message;
        // The Head is also a member of the department's faculty directory.
        $facultyMembers = $faculty->reject(fn($member)=>($showHead && $member->id===$head->id)||($showDean && $member->id===$dean->id))->values();
        if ($showHead) {
            $facultyMembers = $facultyMembers->prepend($head);
        }
        $facultyMembers = $facultyMembers->unique(fn($member)=>$member->canonical()->getKey())->values();
        $facilities = collect($department->facilities ?? [])->filter(fn($item)=>filled($item['title']??null))->values();

        $departmentLinks = collect([
            ['label' => 'Overview', 'id' => 'department-overview', 'show' => true],
            ['label' => 'Head', 'id' => 'department-head', 'show' => $showHead],
            ['label' => 'Programmes', 'id' => 'programmes', 'show' => $programs->isNotEmpty()],
            ['label' => 'Dean', 'id' => 'department-dean', 'show' => $showDean],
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
<div class="academic-suite academic-department cse-reference" data-reference="cse" data-department-layout="shared" data-department="{{ $department->slug }}" data-academic-page="department">
@if($hero)
    <section class="atlas-hero atlas-hero-cinematic department-cinematic-hero" aria-label="{{ $department->name }} featured image">
        <div class="hero-photo-link">
            <img class="hero-image" src="{{ $hero }}" @if($heroSrcset) srcset="{{ $heroSrcset }}" sizes="100vw" @endif alt="{{ $department->name }}" fetchpriority="high" decoding="async">
        </div>
    </section>
@endif
<x-atlas.cse-intro :department="$department" :stats="$stats" :programs="$programs"/>
<x-atlas.cse-section-nav :links="$departmentLinks"/>
<div class="dept-editorial cse-chapters">

    @if($showHead)
    <section class="cse-chapter cse-leadership cse-head-section" aria-labelledby="cse-head-title">
        <h2 id="cse-head-title">{{ filled($department->head_message) ? 'Message from the Head' : 'Head of the Department' }}</h2>
        <div class="cse-leadership-list">
            <x-atlas.cse-leader id="department-head" :person="$head" heading="Head of the Department" :role="$department->name" :message="$department->head_message" :quote="$head->home_quote" :hide-message-heading="true"/>
        </div>
    </section>
    @endif

    @if($programs->isNotEmpty())
    <section class="cse-study cse-study-editorial" id="programmes" aria-labelledby="cse-study-title">
        <div class="cse-study-inner">
            <div class="cse-study-heading">
                <h2 id="cse-study-title">Academic programmes</h2>
                <a class="cse-study-index" href="{{ route('academics.index') }}">Explore all university programmes <span aria-hidden="true">↗</span></a>
            </div>
            <div class="cse-study-list">
                @foreach($programs as $program)
                @php
                    $entryRoutes=collect($program->entry_routes ?? []);
                    $programmeFacts=$entryRoutes->isNotEmpty()
                        ? ['Entry pathways'=>$entryRoutes->count()]
                        : array_filter(['Duration'=>$program->duration, 'Credits'=>$program->credit_hours],fn($value)=>filled($value));
                    $admissionOpen=$program->is_admission_open&&(!$program->application_deadline||$program->application_deadline->gte(today()));
                @endphp
                <article class="cse-degree cse-degree-editorial">
                    <div class="cse-degree-name">
                        <p>{{ $program->levelLabel() }}@if(filled($program->degree)) · {{ $program->degree }}@endif</p>
                        <h3><a href="{{ route('programs.show',$program->slug) }}">{{ $program->name }}</a></h3>
                        @if($admissionOpen)<span class="cse-open"><i aria-hidden="true"></i>Admission open</span>@endif
                    </div>
                    @if(count($programmeFacts))
                    <dl class="cse-degree-facts">
                        @foreach($programmeFacts as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                    </dl>
                    @endif
                    <a class="cse-study-link" href="{{ route('programs.show',$program->slug) }}" aria-label="Programme details: {{ $program->name }}">Programme details <span aria-hidden="true">↗</span></a>
                </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if($showDean||$facultyMembers->isNotEmpty()||$officers->isNotEmpty())
    <section class="cse-chapter cse-people" aria-labelledby="cse-people-title">
        <div class="cse-heading-line"><h2 id="cse-people-title">Our people</h2><a class="text-link" href="/faculty">University faculty directory ↗</a></div>
        @if($showDean)
        <div class="cse-dean-feature">
            <x-atlas.cse-leader id="department-dean" :person="$dean" heading="Dean of the Faculty" :role="$department->faculty?->name ?: 'Faculty'" :message="$showDeanMessage ? $department->faculty?->dean_message : null" :quote="$showDeanMessage ? $dean->home_quote : null"/>
        </div>
        @endif
        @if($facultyMembers->isNotEmpty())
        <section id="department-faculty" class="cse-people-group">
            <h3 class="cse-group-title">Faculty members</h3>
            <div class="cse-directory" data-dept-directory>
                @if($facultyMembers->count()>1)<div data-dept-search data-cse-faculty-filter></div>@endif
                <div class="cse-people-grid cse-faculty-cards">@foreach($facultyMembers as $member)<x-atlas.cse-person :person="$member" variant="card" :department-name="$department->name" :is-head="$showHead && $member->id === $head->id"/>@endforeach</div>
            </div>
        </section>
        @endif
        @if($officers->isNotEmpty())
        <section id="department-staff" class="cse-people-group"><h3 class="cse-group-title">Officers &amp; staff</h3><div class="cse-people-grid cse-staff-grid">@foreach($officers as $officer)<x-atlas.cse-person :person="$officer"/>@endforeach</div></section>
        @endif
    </section>
    @endif

    @if($facilities->isNotEmpty())
    <section class="cse-chapter cse-facilities-section" id="department-facilities" aria-labelledby="cse-facilities-title">
        <div class="cse-facilities-heading">
            <h2 id="cse-facilities-title">Facilities &amp; labs</h2>
            <span>{{ $facilities->count() }} {{ \Illuminate\Support\Str::plural('facility', $facilities->count()) }}</span>
        </div>
        <div id="cse-facilities-mount" class="cse-facility-fallback">
            @foreach($facilities as $item)
                <section data-facility-title="{{ $item['title'] }}" class="cse-facility-record">
                    <h3>{{ $item['title'] }}</h3>
                    <div data-facility-body class="atlas-rich">{!! $item['description']??'' !!}</div>
                </section>
            @endforeach
        </div>
    </section>
    @endif

    @if($notices->isNotEmpty())
    <section class="cse-chapter" id="department-notices">
        <div class="cse-heading-line"><h2>Notices</h2><a class="text-link" href="/notices">All notices ↗</a></div>
        <div class="cse-notice-list">@foreach($notices as $notice)
            <a href="{{ url('/notices/'.$notice->slug) }}"><time>{{ $notice->notice_date?->format('d M Y') }}</time><span>@if($notice->isPinned())<small>Important</small>@endif<strong>{{ $notice->title }}</strong></span><span aria-hidden="true">↗</span></a>
        @endforeach</div>
    </section>
    @endif

    @if($research->isNotEmpty())
    <div id="department-research" class="dept-home-components dept-research-showcase">
        <div id="dept-research-mount">
            <section class="atlas-pad atlas-research"><div class="section-top"><div><span class="small-tag">RESEARCH &amp; INNOVATION</span><h2>Research &amp; publications<span class="period">.</span></h2></div><a class="text-link" href="/research">Explore research <span aria-hidden="true">↗</span></a></div>
                @foreach($research as $item)
                    <a class="research-row" href="{{ url('/research/'.$item->slug) }}"><span class="research-date"><small>{{ $item->published_at?->format('d M Y') ?: 'Research' }}</small></span><h3>{{ $item->title }}</h3><p>{{ $item->excerpt }}</p><span aria-hidden="true">↗</span></a>
                @endforeach
            </section>
        </div>
        <script type="application/json" id="dept-research-data">{!! json_encode($research->map(fn($item)=>['title'=>$item->title,'url'=>url('/research/'.$item->slug),'date'=>$item->published_at?->format('d M Y'),'excerpt'=>$item->excerpt])->values()->all(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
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
