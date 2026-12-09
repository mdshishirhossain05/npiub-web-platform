@props(['person'])
@php
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo','thumb');
@endphp
<article class="cse-person {{ $photo?'cse-person-has-photo':'' }}" data-dept-person data-search="{{ $person->name.' '.$person->position.' '.$person->designation.' '.$person->specialization }}">
    @if($photo)<a class="cse-person-photo" href="{{ $person->profileUrl() }}" aria-label="{{ $person->name }}"><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></a>@endif
    <div class="cse-person-info"><h4><a href="{{ $person->profileUrl() }}">{{ $person->name }}</a></h4><p>{{ $person->designation ?: $person->position }}</p>@if(filled($person->specialization))<p>{{ $person->specialization }}</p>@endif
        <div class="cse-person-actions"><a href="{{ $person->profileUrl() }}">Profile ↗</a>@if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}">Email</a>@endif @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}">Call</a>@endif @if($person->linkedin)<a href="{{ $person->linkedin }}" target="_blank" rel="noopener">LinkedIn ↗</a>@endif</div>
    </div>
</article>
