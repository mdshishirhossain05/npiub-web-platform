@props(['id','eyebrow','title','tone'=>null])
<section id="{{ $id }}" {{ $attributes->class(['dept-section', 'dept-tone-'.$tone => filled($tone)]) }}>
    <header class="dept-section-head"><div><span class="small-tag">{{ $eyebrow }}</span><h2>{{ $title }}</h2></div></header>
    {{ $slot }}
</section>
