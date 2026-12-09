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

        $departmentLinks = collect([
            ['label' => 'Overview', 'id' => 'department-overview', 'show' => filled($department->overview) || filled($department->summary) || ! empty($stats)],
            ['label' => 'Dean’s message', 'id' => 'department-dean', 'show' => $department->show_dean_message && $dean && filled($department->faculty?->dean_message)],
            ['label' => 'Head’s message', 'id' => 'department-head', 'show' => $department->head && filled($department->head_message)],
            ['label' => 'Programmes', 'id' => 'programmes', 'show' => $programs->isNotEmpty()],
            ['label' => 'Faculty', 'id' => 'department-faculty', 'show' => $faculty->isNotEmpty() || $leaders->isNotEmpty()],
            ['label' => 'Officers & staff', 'id' => 'department-staff', 'show' => $officers->isNotEmpty()],
            ['label' => 'Facilities', 'id' => 'department-facilities', 'show' => ! empty($department->facilities)],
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
<x-atlas.academic-title :title="$department->name" :label="$department->faculty?->name ?: 'Academics'" :intro="$department->summary ?: $department->tagline" :facts="collect([$department->established_year ? 'Established '.$department->established_year : null, \App\Support\Masthead::count($programs->count(), 'Programme', 'Programmes'), $head?->is_active ? 'Head: '.$head->name : null])->filter()->all()">
    @if($programs->isNotEmpty())<a class="hero-cta" href="#programmes">Explore programmes ↗</a>@endif
</x-atlas.academic-title>
<nav class="academic-content-nav" aria-label="Explore this department">@foreach($departmentLinks as $link)<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endforeach</nav>
<section class="academic-full-reading">
<div class="atlas-reading atlas-department-content">

@if($department->show_dean_message&&$dean&&filled($department->faculty?->dean_message))<section id="department-dean"><span class="small-tag">Leadership</span><h2>Message from the Dean</h2><x-atlas.academic-leader :person="$dean" :role="'Dean, '.($department->faculty?->name ?: 'Faculty')" :message="$department->faculty->dean_message"/></section>@endif
@if($head&&filled($department->head_message))<section id="department-head"><span class="small-tag">Leadership</span><h2>Message from the Head</h2><x-atlas.academic-leader :person="$head" role="Head of department" :message="$department->head_message"/></section>@endif
@if(filled($department->overview)||filled($department->summary)||!empty($stats))<section id="department-overview"><span class="small-tag">About the department</span><h2>Discover {{ $department->short_name ?: $department->name }}</h2>@if(filled($department->overview))<div class="atlas-rich">{!! $department->overview !!}</div>@elseif(filled($department->summary))<p>{{ $department->summary }}</p>@endif<div class="atlas-dept-stats">@foreach($stats as $stat)<div><strong>{{ $stat['value'] }}{{ $stat['suffix']??'' }}</strong><span>{{ $stat['label'] }}</span></div>@endforeach</div></section>@endif
@if($programs->isNotEmpty())<section id="programmes"><span class="small-tag">Study here</span><h2>Programmes offered</h2><div class="atlas-result-grid">@foreach($programs as $program)<a class="atlas-degree-tile" href="{{ route('programs.show',$program->slug) }}"><small>{{ $program->levelLabel() }} · {{ $program->degree }}</small><h3>{{ $program->name }}</h3><span>{{ collect([empty($program->entry_routes)?$program->duration:count($program->entry_routes).' entry pathways',empty($program->entry_routes)&&$program->credit_hours?$program->credit_hours.' credits':null])->filter()->implode(' · ') }}</span>@if($program->is_admission_open&&(!$program->application_deadline||$program->application_deadline->gte(today())))<span class="atlas-open-label">Admission open</span>@endif<span>Programme details ↗</span></a>@endforeach</div></section>@endif
@if($faculty->isNotEmpty()||$leaders->isNotEmpty())<section id="department-faculty"><span class="small-tag">Meet the team</span><h2>Faculty members</h2><div class="atlas-person-grid">@foreach($leaders as $lead)<x-atlas.person :person="$lead['person']" :role="$lead['role']" :quote="$lead['person']->home_quote"/>@endforeach @foreach($faculty as $member)<x-atlas.person :person="$member" :role="$head&&$member->id===$head->id?'Head of department':null"/>@endforeach</div><a class="text-link" href="/faculty">All faculty ↗</a></section>@endif
@if($officers->isNotEmpty())<section id="department-staff"><span class="small-tag">Our people</span><h2>Officers & staff</h2><div class="atlas-person-grid">@foreach($officers as $officer)<x-atlas.person :person="$officer"/>@endforeach</div></section>@endif
@if(!empty($department->facilities))<section id="department-facilities"><span class="small-tag">On campus</span><h2>Facilities & labs</h2><div class="atlas-result-grid">@foreach($department->facilities as $item)<article class="atlas-degree-tile"><small>{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</small><h3>{{ $item['title']??'' }}</h3>@if(filled($item['description']??null))<div class="atlas-rich">{!! $item['description'] !!}</div>@endif</article>@endforeach</div></section>@endif
@if($gal->isNotEmpty())<section id="department-gallery"><span class="small-tag">Campus life</span><h2>Gallery</h2><div class="atlas-photo-wall">@foreach($gal as $g)<a href="{{ $g['full'] }}" target="_blank" rel="noopener"><img src="{{ $g['thumb'] }}" alt="{{ $g['cap'] }}" loading="lazy"><span>{{ $g['cap'] }} ↗</span></a>@endforeach</div><a class="text-link" href="/galleries">View all galleries ↗</a></section>@endif
@if($notices->isNotEmpty())<section id="department-notices"><h2>Department notices</h2>@foreach($notices as $notice)<a class="atlas-degree-row" href="{{ url('/notices/'.$notice->slug) }}"><span><small>{{ $notice->notice_date?->format('d M Y') }} @if($notice->isPinned()) · Important @endif</small><strong>{{ $notice->title }}</strong></span><span>↗</span></a>@endforeach<a class="text-link" href="/notices">All notices ↗</a></section>@endif
@if($research->isNotEmpty())<section id="department-research"><h2>Research & publications</h2><div class="atlas-result-grid">@foreach($research as $item)<a class="atlas-degree-tile" href="{{ url('/research/'.$item->slug) }}">@php $cover=\App\Support\Picture::from($item,'cover','thumb'); @endphp @if($cover)<img src="{{ $cover }}" alt="{{ $item->title }}" loading="lazy">@endif<small>{{ $item->published_at?->format('d M Y') }}</small><h3>{{ $item->title }}</h3><p>{{ $item->excerpt }}</p><span>Read more ↗</span></a>@endforeach</div><a class="text-link" href="/research">All research ↗</a></section>@endif
@if($alumni->isNotEmpty())<section id="department-alumni"><h2>Notable alumni</h2><div class="atlas-person-grid">@foreach($alumni as $a)<article class="atlas-degree-tile">@if($a->getFirstMediaUrl('photo'))<img src="{{ $a->getFirstMediaUrl('photo') }}" alt="{{ $a->name }}" loading="lazy">@endif<h3>{{ $a->name }}</h3><p>{{ $a->designation ?: $a->current_position }}</p><small>{{ $a->batch ? 'Batch '.$a->batch : ($a->graduation_year?'Class of '.$a->graduation_year:'') }}</small>@if($quote=\App\Support\OwnWords::quote($a->testimonial,$a->name))<p>{{ $quote }}</p>@endif<a class="text-link" href="{{ url('/alumni/'.$a->slug) }}">Profile ↗</a></article>@endforeach</div><a class="text-link" href="/alumni">All alumni ↗</a></section>@endif
@if($showAdm)<section id="admission"><span class="small-tag">Join us</span><h2>Admission information</h2>@if(filled($department->admission_info))<div class="atlas-rich">{!! $department->admission_info !!}</div>@endif @if(filled($department->eligibility))<h3>Eligibility requirements</h3><div class="atlas-rich">{!! $department->eligibility !!}</div>@endif @if($hasFees)<h3>Cost breakdown · {{ $department->fee_intake }}</h3><x-atlas.fee-table :department="$department"/>@endif @if($hasSch)<h3>Scholarship opportunities</h3><x-atlas.fee-table :department="$department" :scholarships="true"/>@endif @if($admContacts->isNotEmpty())<h3>Admission enquiries</h3><div class="atlas-result-grid">@foreach($admContacts as $c)<div class="atlas-degree-tile"><strong>{{ $c['name'] }}</strong><span>{{ $c['role']??'' }}</span>@if(filled($c['phone']??null))<a href="{{ \App\Support\Dial::tel($c['phone']) }}">{{ $c['phone'] }}</a>@endif</div>@endforeach</div>@endif<a class="hero-cta" href="/admissions">Apply for admission ↗</a></section>@endif
@if($department->contact_phone||$department->contact_email)<section id="department-contact"><h2>Contact</h2>@if($department->contact_phone)<p><a href="{{ \App\Support\Dial::tel($department->contact_phone) }}">{{ $department->contact_phone }}</a></p>@endif @if($department->contact_email)<p><a href="{{ \App\Support\Dial::mailto($department->contact_email) }}">{{ $department->contact_email }}</a></p>@endif</section>@endif
</div></section></div></x-atlas.layout>