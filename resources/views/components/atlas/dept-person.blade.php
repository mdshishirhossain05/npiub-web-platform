@props(['person','role'=>null])
@php
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo','thumb');
@endphp
<article class="dept-person" data-dept-person data-search="{{ $person->name.' '.$person->position.' '.$person->designation.' '.$person->specialization }}">
    <a class="dept-person-image {{ $photo ? '' : 'dept-person-no-photo' }}" href="{{ $person->profileUrl() }}" aria-label="{{ $person->name }}">@if($photo)<img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async">@else<span>{{ \App\Support\Initials::of($person->name) }}</span>@endif</a>
    <div class="dept-person-details"><h3><a href="{{ $person->profileUrl() }}">{{ $person->name }}</a></h3><p>{{ $person->designation ?: $person->position }}</p>@if($role)<p>{{ $role }}</p>@endif @if($person->specialization)<p>{{ $person->specialization }}</p>@endif
        <div class="dept-person-links">@if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}">Email</a>@endif @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}">Call</a>@endif @if($person->linkedin)<a href="{{ $person->linkedin }}" target="_blank" rel="noopener">LinkedIn ↗</a>@endif <a href="{{ $person->profileUrl() }}">Profile ↗</a></div>
    </div>
</article>
