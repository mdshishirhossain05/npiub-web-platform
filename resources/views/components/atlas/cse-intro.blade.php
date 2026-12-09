@props(['department','stats','programs'])
@php
    $facts=collect($stats)->filter(fn($fact)=>filled($fact['label']??null)&&filled($fact['value']??null));
    if($department->established_year&&!$facts->contains(fn($fact)=>in_array(strtolower(trim($fact['label'])),['established','founded'],true))){
        $facts->prepend(['value'=>$department->established_year,'label'=>'Established']);
    }
    $overview=filled($department->overview)?$department->overview:null;
    $summary=filled($department->summary)?$department->summary:null;
@endphp
<header class="academic-title cse-intro" id="department-overview" aria-labelledby="cse-department-title">
    <nav aria-label="Breadcrumb" class="cse-intro-breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><a href="{{ route('academics.index') }}">Academics</a><span aria-hidden="true">/</span><span aria-current="page">{{ $department->short_name ?: $department->name }}</span></nav>
    <div class="cse-intro-main {{ !$overview&&!$summary?'cse-intro-main-solo':'' }}">
        <div class="cse-intro-title">
            @if($department->faculty)<a class="cse-faculty-label" href="{{ route('faculty.show',$department->faculty->slug) }}">{{ $department->faculty->name }} <span aria-hidden="true">↗</span></a>@endif
            <h1 id="cse-department-title">{{ $department->name }}</h1>
            @if(filled($department->tagline))<p class="cse-intro-tagline">{{ $department->tagline }}</p>@endif
            @if($programs->isNotEmpty())<a class="cse-intro-action" href="#programmes">Explore programmes <span aria-hidden="true">↗</span></a>@endif
        </div>
        @if($overview||$summary)
            <div class="cse-intro-reading"><h2>About the department</h2>
                @if($overview)<div class="atlas-rich">{!! $overview !!}</div>@else<p>{{ $summary }}</p>@endif
            </div>
        @endif
    </div>
    @if($facts->isNotEmpty())<dl class="cse-intro-facts" aria-label="Department at a glance">@foreach($facts as $fact)<div><dt>{{ $fact['label'] }}</dt><dd>{{ $fact['value'] }}{{ $fact['suffix']??'' }}</dd></div>@endforeach</dl>@endif
</header>
