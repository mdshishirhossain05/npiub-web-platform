@props(['person','role','message'=>null,'quote'=>null,'facultyUrl'=>null])
@if($person?->is_active)
@php
    $media = $person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo = app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo');
@endphp
<article class="academic-leader {{ $photo ? 'academic-leader-photo' : '' }}">
    @if($photo)<figure><img src="{{ $photo }}" alt="{{ $person->name }}" decoding="async" loading="lazy"></figure>@endif
    <div class="academic-leader-identity">
        <span class="institution-eyebrow"><i></i>{{ $role }}</span>
        <h2>{{ $person->name }}</h2>
        @if($person->designation || $person->position)<p>{{ $person->designation ?: $person->position }}</p>@endif
        @if(filled($quote))<p class="academic-leader-quote">{{ $quote }}</p>@endif
        <div class="academic-leader-links"><a href="{{ $person->profileUrl() }}">View profile <span aria-hidden="true">↗</span></a>@if($facultyUrl)<a href="{{ $facultyUrl }}">Faculty overview <span aria-hidden="true">↗</span></a>@endif</div>
        @if($person->email || $person->contact)<div class="academic-leader-contact">@if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}">Email</a>@endif @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}">Call</a>@endif</div>@endif
    </div>
    @if(filled($message))<div class="academic-leader-message"><h3>Message</h3><div class="atlas-rich">{!! $message !!}</div></div>@endif
</article>
@endif
