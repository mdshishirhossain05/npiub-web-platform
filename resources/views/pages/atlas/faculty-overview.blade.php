<x-atlas.layout :title="$faculty->name" :description="$faculty->seoDescription()">
<div class="academic-suite academic-refined academic-faculty-profile" data-academic-page="faculty" data-academic-design="refined">
    <x-atlas.cover :title="$faculty->name" label="Faculty" :intro="$faculty->summary" :image="\App\Support\Picture::from($faculty,'cover','large')" parent="Academics" :parent-url="route('academics.index')" :facts="collect([$faculty->departments->count().' '.\Illuminate\Support\Str::plural('department',$faculty->departments->count()),$faculty->departments->sum(fn($d)=>$d->programs->count()).' '.\Illuminate\Support\Str::plural('programme',$faculty->departments->sum(fn($d)=>$d->programs->count())),$faculty->dean?->is_active?'Dean: '.$faculty->dean->name:null])->filter()->all()"><a class="hero-cta" href="#departments">Departments &amp; programmes ↗</a></x-atlas.cover>
    <nav class="academic-content-nav" aria-label="Explore this faculty">@if($faculty->dean?->is_active)<a href="#faculty-leadership">Leadership</a>@endif @if(filled($faculty->vision)||filled($faculty->mission))<a href="#faculty-aims">Vision &amp; mission</a>@endif <a href="#departments">Departments &amp; programmes</a></nav>
    @if($faculty->dean?->is_active)
    <section class="academic-section academic-faculty-leadership" id="faculty-leadership" aria-labelledby="faculty-leadership-title">
        <h2 id="faculty-leadership-title">{{ filled($faculty->dean_message) ? 'Message from the Dean' : 'Academic leadership' }}</h2>
        <div class="academic-dean-spread {{ filled($faculty->dean_message)||filled($faculty->dean_quote)?'has-letter':'' }}">
            <x-atlas.academic-dean-card :faculty="$faculty"/>
            @if(filled($faculty->dean_message)||filled($faculty->dean_quote))
            <div class="academic-dean-letter">
                @if(filled($faculty->dean_message))<div class="atlas-rich">{!! $faculty->dean_message !!}</div>@endif
                @if(filled($faculty->dean_quote))<blockquote>{{ $faculty->dean_quote }}</blockquote>@endif
            </div>
            @endif
        </div>
    </section>
    @endif
    @if(filled($faculty->vision)||filled($faculty->mission))
    <section class="academic-section academic-aims" id="faculty-aims" aria-labelledby="faculty-aims-title">
        <h2 id="faculty-aims-title">Vision &amp; mission</h2>
        <div class="academic-aims-grid">@foreach(['Vision'=>$faculty->vision,'Mission'=>$faculty->mission] as $title=>$content)@if(filled($content))<article><h3>{{ $title }}</h3><div class="atlas-rich">{!! $content !!}</div></article>@endif @endforeach</div>
    </section>
    @endif
    <section class="academic-section academic-faculty-catalogue" id="departments" aria-labelledby="faculty-catalogue-title">
        <div class="academic-refined-heading"><h2 id="faculty-catalogue-title">Departments &amp; programmes</h2><a class="text-link" href="{{ route('academics.index') }}">All faculties ↗</a></div>
        <div class="academic-catalogue-list">@forelse($faculty->departments as $dept)
            <article class="academic-catalogue-department">
                <div class="academic-catalogue-identity">
                    @if(filled($dept->short_name))<span class="small-tag">{{ $dept->short_name }}</span>@endif
                    <h3><a href="{{ route('departments.show',$dept->slug) }}">{{ $dept->name }}</a></h3>
                    @if(filled($dept->tagline?:$dept->summary))<p>{{ \Illuminate\Support\Str::limit(trim(strip_tags((string)($dept->tagline?:$dept->summary))),160) }}</p>@endif
                    <a class="academic-catalogue-visit" href="{{ route('departments.show',$dept->slug) }}">Visit department <span aria-hidden="true">↗</span></a>
                </div>
                <div class="academic-catalogue-programmes">
                    @forelse($dept->programs as $program)
                    <a class="academic-catalogue-programme" href="{{ route('programs.show',$program->slug) }}"><div><small>{{ $program->levelLabel() }}@if(filled($program->degree)) · {{ $program->degree }}@endif</small><strong>{{ $program->name }}</strong><span>{{ collect([$program->duration,$program->credit_hours?$program->credit_hours.' credits':null])->filter()->implode(' · ') }}</span></div><span aria-hidden="true">↗</span></a>
                    @empty<p>No programmes listed yet.</p>@endforelse
                </div>
            </article>
        @empty<p>No departments listed yet.</p>@endforelse</div>
    </section>
</div></x-atlas.layout>