@props(['links'])
@php
    $links=collect($links);
    $primary=$links->whereIn('id',['department-overview','department-head','programmes','department-faculty','admission'])->values();
    $extra=$links->whereNotIn('id',$primary->pluck('id'))->values();
@endphp
@if($links->isNotEmpty())
<nav class="cse-section-nav dept-section-navigation" aria-label="Explore this department">
    @foreach($primary as $link)<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endforeach
    @if($extra->isNotEmpty())
        <div id="cse-section-menu">
            <details class="dept-more-nav"><summary>More <span aria-hidden="true">+</span></summary><div>@foreach($extra as $link)<a href="#{{ $link['id'] }}">{{ $link['label'] }}</a>@endforeach</div></details>
        </div>
        <script type="application/json" id="cse-section-menu-data">{!! json_encode($extra->map(fn($link)=>['title'=>$link['label'],'href'=>'#'.$link['id']])->all(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
    @endif
</nav>
@endif
