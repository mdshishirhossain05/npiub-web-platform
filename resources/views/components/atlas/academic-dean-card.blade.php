@props(['faculty','showQuote'=>false])
@php
    $person=$faculty->dean;
    $media=$person?->getFirstMedia('photo') ?: $person?->canonical()->getFirstMedia('photo');
    $photo=$person && $media && !preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? \App\Support\Picture::from($person,'photo') : null;
    $quote=$showQuote ? \Illuminate\Support\Str::limit(trim((string)$faculty->dean_quote),160) : null;
@endphp
@if($person?->is_active)
<article class="academic-dean-card">
    <div class="academic-dean-band"><span>Dean of the Faculty</span><span class="academic-dean-mark" aria-hidden="true"></span></div>
    @if($photo)<div class="academic-dean-portrait-stage"><figure><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></figure></div>@endif
    <div class="academic-dean-identity">
        <h3>{{ $person->name }}</h3><p class="academic-dean-faculty">{{ $faculty->name }}</p>
        @if(filled($person->designation ?: $person->position))<p>{{ $person->designation ?: $person->position }}</p>@endif
        @if(filled($quote))<blockquote>{{ $quote }}</blockquote>@endif
    </div>
    <div class="academic-dean-actions">
        <a href="{{ $person->profileUrl() }}">View profile <span aria-hidden="true">↗</span></a>
        @if($showQuote && $faculty->is_active)<a href="{{ route('faculty.show',$faculty->slug) }}">Faculty overview <span aria-hidden="true">↗</span></a>@endif
        @if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}">Email</a>@endif
        @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}">Call</a>@endif
    </div>
</article>
@endif
