<x-atlas.layout :title="$page->seoTitle()" :description="$page->seoDescription()">
<div class="academic-suite academic-hub academic-refined" data-academic-page="information" data-academic-design="refined">
    <x-atlas.academic-title :title="$page->title" :label="$page->eyebrow ?: 'Academic information'" :intro="$page->excerpt"/>
    <section class="academic-section academic-information-spread">
        @if(filled($page->content))<div class="academic-information-reading"><div class="atlas-rich academic-reading">{!! $page->content !!}</div></div>@endif
        <aside class="academic-resource-index" aria-labelledby="academic-resources-title">
            <h2 id="academic-resources-title">Academic resources</h2>
            @foreach([['Faculties & programmes','Discover faculties, departments and degree programmes.','/academics'],['Deans of Faculty','Meet the academic leadership.','/faculty/deans'],['Academic Calendar','View published semester dates and examinations.','/academic-calendar'],['Faculty Members','Explore the teaching community.','/faculty']] as [$name,$description,$url])
            <a href="{{ $url }}"><div><strong>{{ $name }}</strong><p>{{ $description }}</p></div><span aria-hidden="true">↗</span></a>
            @endforeach
        </aside>
    </section>
</div></x-atlas.layout>