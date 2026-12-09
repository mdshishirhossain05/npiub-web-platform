<x-atlas.layout :title="$page->seoTitle()" :description="$page->seoDescription()">
<div class="academic-suite academic-hub" data-academic-page="information">
    <x-atlas.academic-title :title="$page->title" :label="$page->eyebrow ?: 'Academic information'" :intro="$page->excerpt"/>
    @if(filled($page->content))<section class="academic-section"><div class="atlas-rich academic-reading">{!! $page->content !!}</div></section>@endif
    <section class="academic-section"><h2>Academic resources</h2><div class="academic-resource-grid">
        @foreach([['Faculties & programmes','Discover faculties, departments and degree programmes.','/academics'],['Deans of Faculty','Meet the academic leadership.','/faculty/deans'],['Academic Calendar','View published semester dates and examinations.','/academic-calendar'],['Faculty Members','Explore the teaching community.','/faculty']] as [$name,$description,$url])
            <a href="{{ $url }}"><strong>{{ $name }}</strong><p>{{ $description }}</p><span aria-hidden="true">↗</span></a>
        @endforeach
    </div></section>
</div>
</x-atlas.layout>
