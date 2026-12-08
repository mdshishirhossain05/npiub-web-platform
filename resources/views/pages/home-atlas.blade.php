@php
    $ht = fn ($key, $default) => \App\Models\SiteSetting::get('home', $key, $default);
    $picture = fn ($model, $collection, $size) => \App\Support\Picture::from($model, $collection, $size);
    $slides = $sliders->map(fn ($s) => [
        'image' => $picture($s, 'image', 'web'), 'title' => $s->title, 'subtitle' => $s->subtitle,
        'kicker' => $s->kicker, 'label' => $s->cta_label, 'url' => $s->cta_url,
        'focal' => \App\Support\Masthead::focus($s->focal),
        'srcset' => \App\Support\Picture::srcset($s, 'image', \App\Models\Slider::WIDTHS),
    ])->filter(fn ($s) => filled($s['image']))->values();
    if ($slides->isEmpty()) {
        $slides = collect([['image' => asset('images/convocation/graduates.webp'), 'title' => 'The first convocation', 'subtitle' => 'NPI University of Bangladesh, 2025', 'kicker' => 'Campus life', 'label' => 'Explore the gallery', 'url' => url('/galleries'), 'focal' => 'center', 'srcset' => '']]);
    }
    $chrome = \App\Support\AtlasChrome::data();
    $groups = $chrome['groups'];
    $utilities = $chrome['utilities'];
    $vc = collect($leaders)->first(fn ($l) => str_contains(strtolower($l['position']), 'vice') && str_contains(strtolower($l['position']), 'chancellor') && !str_contains(strtolower($l['position']), 'pro'));
    $data = [
        'crest' => \App\Support\Crest::at(150),
        'slides' => $slides->all(),
        'groups' => $groups,
        'utilities' => $utilities,
        'approval' => \App\Models\SiteSetting::get('site', 'topbar_text', 'UGC & Govt. Approved'),
        'faculties' => $faculties->map(fn ($f) => ['name' => $f->name, 'url' => url('/academics/'.$f->slug), 'departments' => $f->departments->map(fn ($d) => ['name' => $d->name, 'url' => url('/departments/'.$d->slug), 'image' => $picture($d, 'hero', 'hero') ?: $picture($d, 'image', 'thumb'), 'programmes' => $d->programs->map(fn ($p) => ['name' => $p->name, 'url' => url('/programmes/'.$p->slug)])->values()->all()])->values()->all()])->values()->all(),
        'stats' => $stats, 'features' => $features, 'welcome' => array_map(fn ($s) => is_string($s) ? trim(strip_tags($s)) : $s, $welcome),
        'leaders' => collect([$chairman, $vc])->filter()->filter(fn ($l) => filled($l['message'] ?? null))->unique('link')->values()->all(),
        'news' => $news->map(fn ($n) => ['title' => $n->title, 'date' => $n->published_at?->format('d M Y'), 'category' => $n->category, 'image' => $picture($n,'cover','large'), 'excerpt' => $n->excerpt, 'url' => url('/news/'.$n->slug)])->values()->all(),
        'notices' => $notices->map(fn ($n) => ['title' => $n->title, 'date' => $n->notice_date?->format('d M Y'), 'url' => url('/notices/'.$n->slug), 'important' => $n->isPinned()])->values()->all(),
        'events' => $events->map(fn ($e) => ['title' => $e->title, 'date' => $e->starts_at?->format('d M Y'), 'excerpt' => $e->venue, 'url' => url('/events/'.$e->slug)])->values()->all(),
        'research' => $research->map(fn ($r) => ['title' => $r->title, 'date' => $r->published_at?->format('d M Y'), 'excerpt' => $r->excerpt, 'url' => url('/research/'.$r->slug)])->values()->all(),
        'alumni' => $alumni->map(fn ($a) => ['name' => $a->name, 'role' => $a->designation ?: $a->current_position, 'photo' => $picture($a,'photo','thumb'), 'quote' => \App\Support\OwnWords::quote($a->testimonial,$a->name), 'url' => url('/alumni/'.$a->slug), 'department' => $a->department?->name, 'featured' => $a->is_featured, 'batch' => $a->batch ? 'Batch '.$a->batch : ($a->graduation_year ? 'Class of '.$a->graduation_year : '')])->values()->all(),
        'gallery' => $galleryImages->take(8)->map(fn ($g) => ['image' => $picture($g,'image','large'), 'full' => \App\Support\Picture::from($g,'image'), 'title' => $g->title ?: trim(strip_tags((string) $g->description)) ?: $g->album?->title ?: 'Campus life', 'url' => $g->album?->slug ? url('/galleries/'.$g->album->slug) : url('/galleries')])->filter(fn ($g) => filled($g['image']))->values()->all(),
        'titles' => collect(['academics_title'=>'Faculties & Programmes','lead_title'=>'Messages from Our Leadership','news_title'=>'Newsroom','research_title'=>'Research & Publications','alumni_title'=>'Alumni Spotlight','gallery_title'=>'Moments from NPIUB','cta_title'=>'Begin your journey at NPIUB.'])->map(fn ($default,$key) => $ht($key,$default))->all(),
        'contact' => $chrome['contact'],
    ];
    $data['lensPreview'] = request()->routeIs('design.atlas') && request()->query('moments') === 'lens';
    $data['exhibitionPreview'] = request()->routeIs('design.atlas') && request()->query('moments') === 'exhibition';
    $data['directory'] = $chrome['directory'];
    $data['credentials'] = filter_var($ht('creds_show','1'), FILTER_VALIDATE_BOOLEAN) ? collect([
        ['title'=>$ht('creds_1_title','UGC & Govt. Approved'),'note'=>$ht('creds_1_note','Approved by the Government of the People’s Republic of Bangladesh and recognized by the University Grants Commission.')],
        ['title'=>$ht('creds_2_title',''),'note'=>$ht('creds_2_note','')]
    ])->filter(fn ($i)=>filled($i['title']))->values()->all() : [];
    $data['credentialsLabel'] = $ht('creds_label','The Standing of the University');
    $footerDefaults = [
        'footer_explore'=>[['label'=>'About NPIUB','url'=>'/about'],['label'=>'Academics','url'=>'/academics'],['label'=>'Admissions','url'=>'/admissions'],['label'=>'Research','url'=>'/research'],['label'=>'Notices','url'=>'/notices']],
        'footer_offices'=>[['label'=>'Vice-Chancellor','url'=>'/office-vice-chancellor'],['label'=>'Registrar','url'=>'/office-registrar'],['label'=>'Controller of Exams','url'=>'/office-controller'],['label'=>'Admission Office','url'=>'/office-admission']]
    ];
    $data['footerLinks'] = collect($footerDefaults)->map(fn ($default,$key)=>collect(json_decode((string) \App\Models\SiteSetting::get('site',$key),true) ?: $default)->filter(fn($l)=>filled($l['label']??null)&&filled($l['url']??null))->values()->all())->all();
    $data['footerAbout'] = \App\Models\SiteSetting::get('site','footer_about','A private university committed to quality education, research and ethical graduates.');
    $data['credit'] = ['developer'=>config('branding.developer_name'),'developerUrl'=>config('branding.developer_url'),'studio'=>config('branding.studio_name'),'studioUrl'=>config('branding.studio_url')];
    $data['year'] = now()->year;
    $data['homeUrl'] = config('atlas.enabled') ? url('/') : url('/campus-design');
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<x-seo :title="config('app.name').' — Official Website'" :description="\Illuminate\Support\Str::limit(strip_tags($welcome['lead'] ?? ''),158)" />
<link rel="icon" href="{{ asset('favicon.ico') }}">
@vite(['resources/css/atlas.css','resources/js/npiub/atlas-home.ts'])
</head>
<body>
<div id="atlas">
<div class="atlas atlas-home-fallback">
<a class="skip-link" href="#main">Skip to content</a>
<header class="atlas-fallback-header"><a href="{{ $data['homeUrl'] }}" class="atlas-fallback-brand"><img src="{{ $data['crest'] }}" alt="" width="48" height="48"><span><strong>NPI University of Bangladesh (NPIUB)</strong><small>North Pacific International University of Bangladesh</small></span></a><a href="{{ route('navigation.directory') }}" class="atlas-fallback-menu">Menu</a></header>
<main id="main" tabindex="-1">
<section class="atlas-fallback-hero" aria-label="Featured university photograph"><h1 class="sr-only">NPI University of Bangladesh</h1>
<img src="{{ $data['slides'][0]['image'] }}" @if(filled($data['slides'][0]['srcset'])) srcset="{{ $data['slides'][0]['srcset'] }}" sizes="100vw" @endif alt="{{ $data['slides'][0]['title'] }}" fetchpriority="high" decoding="async" width="1600" height="900"></section>
<section class="atlas-fallback"><h2>Explore NPIUB</h2><p>{{ $welcome['lead'] ?? '' }}</p><nav aria-label="University services"><a href="/admissions">Admissions</a> · <a href="/tuition-fees">Tuition &amp; Fees</a> · <a href="/academic-calendar">Academic Calendar</a> · <a href="/downloads">Downloads</a></nav>
@foreach (collect($data['directory'])->groupBy('group') as $group=>$entries)
<h2>{{ $group }}</h2>
@foreach ($entries as $entry)<p><a href="{{ $entry['loc'] }}">{{ $entry['title'] }}</a></p>@endforeach
@endforeach
</section></main></div>
</div>
<script id="atlas-data" type="application/json">{!! json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
</body>
</html>