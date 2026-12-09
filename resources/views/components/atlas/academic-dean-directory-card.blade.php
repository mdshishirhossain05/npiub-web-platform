@props(['faculty'])
@php
    $person=$faculty->dean;
    $media=$person?->getFirstMedia('photo') ?: $person?->canonical()->getFirstMedia('photo');
    $photo=$person && $media && !preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? \App\Support\Picture::from($person,'photo') : null;
    $quote=\Illuminate\Support\Str::limit(trim((string)$faculty->dean_quote),160);
@endphp
@if($person?->is_active)
<article class="dean-editorial-card {{ $photo?'dean-editorial-with-portrait':'dean-editorial-without-portrait' }}" aria-labelledby="dean-{{ $faculty->id }}-name">
    <header class="dean-editorial-header">
        <p>Dean of the Faculty</p>
        <h2>{{ $faculty->name }}</h2>
    </header>
    @if($photo)
    <a class="dean-editorial-portrait" href="{{ $person->profileUrl() }}" aria-label="View profile: {{ $person->name }}"><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></a>
    @endif
    <div class="dean-editorial-identity">
        <h3 id="dean-{{ $faculty->id }}-name">{{ $person->name }}</h3>
        @if(filled($person->designation ?: $person->position))<p>{{ $person->designation ?: $person->position }}</p>@endif
        @if(filled($quote))<blockquote>{{ $quote }}</blockquote>@endif
    </div>
    <footer class="dean-editorial-footer">
        <div class="dean-editorial-actions">
            <a class="dean-editorial-profile" href="{{ $person->profileUrl() }}">View profile <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a>
            @if($person->email || $person->contact)
            <div class="dean-editorial-contact">
                @if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}" aria-label="Email {{ $person->name }}" title="Email"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>@endif
                @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}" aria-label="Call {{ $person->name }}" title="Call"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.8v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.1 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.91.69 2.82a2 2 0 0 1-.45 2.11L8.07 9.92a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.33 1.86.56 2.82.69A2 2 0 0 1 22 16.8Z"/></svg></a>@endif
            </div>
            @endif
        </div>
        @if($faculty->is_active)<a class="dean-editorial-faculty-link" href="{{ route('faculty.show',$faculty->slug) }}">Explore faculty <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></a>@endif
    </footer>
</article>
@endif
