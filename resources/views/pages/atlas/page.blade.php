<x-atlas.layout :title="$page->seoTitle()" :description="$page->seoDescription()">
@php
$hasSidebar=$siblings->count()>1;
$root=$sectionRoot&&$sectionRoot->id!==$page->id?$sectionRoot:null;
$roster=$page->rosterPeople();
$bodyContent=$roster->isNotEmpty()?preg_replace('/<table\b[^>]*>.*?<\/table>/is','',(string)$page->content):$page->content;
$carried=$page->messagePage?->is_published&&filled($page->messagePage->content)?$page->messagePage:null;
$holder=$page->headPerson;
$staff=$page->staffPeople();
$together=$holder&&$carried;
$body=filled(trim(strip_tags((string)$bodyContent)))?$bodyContent:(filled($page->excerpt)&&$page->menu_group===\App\Models\Page::GROUP_OFFICES?'<p>'.e($page->excerpt).'</p>':null);
@endphp
<x-atlas.cover :title="$page->title" :label="$page->eyebrow" :intro="$page->excerpt" :parent="$root?->title" :parent-url="$root?url('/'.$root->slug):null"/>
<section class="atlas-pad {{ $hasSidebar?'atlas-reading-grid':'atlas-cms-solo' }}">
@if($hasSidebar)<aside class="atlas-inpage"><p class="small-tag">{{ $sectionRoot->title }}</p>@foreach($siblings as $item)<a href="{{ url('/'.$item->slug) }}" @if($item->id===$page->id)aria-current="page"@endif>{{ $item->title }}</a>@endforeach</aside>@endif
<div class="atlas-reading">
@if($page->template==='leadership-message'&&$page->featurePerson)
@php $person=$page->featurePerson;$words=filled($person->home_message)?$person->home_message:$page->content; @endphp
<section class="atlas-message-layout"><x-atlas.person :person="$person"/><div class="atlas-rich">{!! $words !!}</div></section>
@else
@if($holder)<section>@if($together)<h2>{{ $carried->eyebrow ?: $carried->title }}</h2><div class="atlas-message-layout"><x-atlas.person :person="$holder" role="Office holder"/><div class="atlas-rich">{!! filled($holder->home_message)?$holder->home_message:$carried->content !!}</div></div>@else<h2>Office holder</h2><div class="atlas-roster-lead"><x-atlas.person :person="$holder"/></div>@endif</section>@endif
@if($staff->isNotEmpty())<section><h2>Others in this office</h2><div class="atlas-person-grid">@foreach($staff as $member)<x-atlas.person :person="$member"/>@endforeach</div></section>@endif
@if($carried&&!$together)<section><h2>{{ $carried->eyebrow ?: $carried->title }}</h2><div class="atlas-rich">{!! filled($carried->featurePerson?->home_message)?$carried->featurePerson->home_message:$carried->content !!}</div>@if($carried->featurePerson)<p>{{ $carried->featurePerson->name }} · {{ $carried->featurePerson->designation ?: $carried->featurePerson->position }}</p>@endif</section>@endif
@if(filled($body))<section>@if($together)<h2>About the office</h2>@endif<div class="atlas-rich">{!! $body !!}</div></section>@endif
@if($roster->isNotEmpty())<section><h2>{{ $page->title }}</h2><x-atlas.roster :people="$roster"/></section>@endif
@if($page->children->isNotEmpty())<section><h2>In this section</h2><div class="atlas-result-grid">@foreach($page->children as $child)<a class="atlas-degree-tile" href="{{ url('/'.$child->slug) }}"><h3>{{ $child->title }}</h3><p>{{ $child->excerpt }}</p><span>Explore ↗</span></a>@endforeach</div></section>@endif
@if($page->slug==='online-admission')<section><h2>University portal</h2><p>Continue to i-EMS for application services, or ask the admissions office for help with your intake.</p><a class="hero-cta" href="https://npiub.pipilikasoft.com/">Open i-EMS portal ↗</a></section>@endif
@if($page->menu_group===\App\Models\Page::GROUP_ADMISSIONS)<section><h2>Next steps</h2><div class="atlas-result-grid">@foreach([['Ask Admissions','Send a question to the admissions team.','/admissions#inquiry'],['Explore programmes','Browse departments and degrees on offer.','/academics'],['Tuition fees','See per-credit costs for every department.','/tuition-fees'],['Financial aid','Scholarships and tuition waivers.','/financial-aid']] as [$title,$description,$url])<a class="atlas-degree-tile" href="{{ $url }}"><h3>{{ $title }}</h3><p>{{ $description }}</p><span>Explore ↗</span></a>@endforeach</div></section>@endif
@if($page->menu_group===\App\Models\Page::GROUP_RESEARCH)<section><h2>Explore research</h2><div class="atlas-result-grid">@foreach(collect([['Publications','Papers, projects and scholarly work.','/research'],['The Journal','Our peer-reviewed academic journal.','/research-journal'],['Research Centres','Centres and labs across the faculties.','/research-centres'],['Publication Ethics','The standards we hold research to.','/publication-ethics']])->reject(fn($l)=>$l[2]==='/'.$page->slug)->take(3) as [$title,$description,$url])<a class="atlas-degree-tile" href="{{ $url }}"><h3>{{ $title }}</h3><p>{{ $description }}</p><span>Visit ↗</span></a>@endforeach</div></section>@endif
@endif</div></section></x-atlas.layout>