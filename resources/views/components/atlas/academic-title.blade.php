@props(['title','label'=>'Academics','intro'=>null,'parent'=>true,'facts'=>[]])
<header class="academic-title">
    <nav aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span>@if($parent)<a href="{{ route('academics.index') }}">Academics</a><span aria-hidden="true">/</span>@endif<span aria-current="page">{{ $title }}</span></nav>
    <div class="academic-title-inner"><div class="academic-title-copy"><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $title }}</h1>@if(filled($intro))<p>{{ $intro }}</p>@endif</div>{{ $slot }}</div>
    @if(count($facts))<div class="academic-facts">@foreach($facts as $fact)<span>{{ $fact }}</span>@endforeach</div>@endif
</header>
