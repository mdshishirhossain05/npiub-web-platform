<x-atlas.layout :title="$page?->meta_title ?: $page?->title ?: 'Academic Calendar'">
<div class="academic-suite academic-refined academic-calendar-refined" data-academic-page="calendar" data-academic-design="refined">
    <x-atlas.academic-title :title="$page?->title ?: 'Academic Calendar'" :label="$page?->eyebrow ?: 'Academic year'" :intro="$page?->excerpt ?: 'Semester dates, registration, examinations and holidays for the academic year.'"/>
    @if($page&&filled($page->content))<section class="academic-section"><div class="atlas-rich academic-reading">{!! $page->content !!}</div></section>@endif
    <section class="academic-section academic-calendar-workspace">
        @if($terms->isNotEmpty())
        <nav class="academic-calendar-nav" aria-label="Academic terms">
            <h2>Academic terms</h2>
            @foreach($terms as $term)<a href="#term-{{ $term->getKey() }}" data-academic-term-link><span>{{ $term->title }}@if(filled($term->session))<small>{{ $term->session }}</small>@endif</span><span aria-hidden="true">↗</span></a>@endforeach
        </nav>
        <div class="academic-calendar-content">
            <div id="academic-calendar-controls"></div>
            @foreach($terms as $term)
            <section id="term-{{ $term->getKey() }}" class="academic-calendar-term" data-calendar-term>
                <div class="academic-calendar-term-header"><div><h2>{{ $term->title }}</h2>@if(filled($term->session))<p class="atlas-term-meta">{{ $term->session }}</p>@endif</div>@if($term->is_current)<span class="atlas-open-label">Current term</span>@endif</div>
                <div class="atlas-calendar-events">
                    @forelse(collect($term->events??[])->filter(fn($e)=>filled($e['event']??null)) as $e)
                    <article data-calendar-event><div class="atlas-calendar-date">{{ $e['date']??'' }}</div><div><h3>{{ $e['event'] }}</h3>@if(filled($e['note']??null))<p>{{ $e['note'] }}</p>@endif</div></article>
                    @empty<p>No dates published for this term.</p>@endforelse
                </div>
            </section>
            @endforeach
        </div>
        @else<p>Academic calendar will be published soon.</p>@endif
    </section>
</div></x-atlas.layout>