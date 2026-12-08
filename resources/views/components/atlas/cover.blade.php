@props(['title','label'=>'','intro'=>'','image'=>null,'parent'=>null,'parentUrl'=>null,'tone'=>'lilac','facts'=>[],'portrait'=>false])
<section class="atlas-interior-hero atlas-cover-{{ $tone }} {{ $image ? 'atlas-cover-with-photo' : 'atlas-cover-text' }} {{ $portrait ? 'atlas-cover-person' : '' }}">
<div class="interior-heading"><nav class="atlas-breadcrumb" aria-label="Breadcrumb"><a href="/">Home</a>@if($parent && $parentUrl)<span>/</span><a href="{{ $parentUrl }}">{{ $parent }}</a>@endif<span>/</span><span>{{ $title }}</span></nav>
@if(filled($label))<span class="small-tag">{{ $label }}</span>@endif
<h1>{{ $title }}</h1>@if(filled($intro))<p>{{ $intro }}</p>@endif
@if(count($facts))<div class="atlas-cover-facts">@foreach($facts as $fact)<span>{{ $fact }}</span>@endforeach</div>@endif
{{ $slot }}</div>
@if($image)<figure class="atlas-cover-photo"><img src="{{ $image }}" alt="{{ $title }}" fetchpriority="high"></figure>@endif
</section>