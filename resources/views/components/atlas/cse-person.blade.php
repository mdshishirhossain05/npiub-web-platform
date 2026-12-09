@props(['person','variant'=>'flat','isHead'=>false])
@php
    $isCard=$variant==='card';
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo','thumb');
    $designation=$person->designation ?: $person->position;
    $profile=$person->profileUrl();
@endphp
<article class="cse-person {{ $isCard?'cse-person-card cse-academic-identity':'cse-person-flat' }} {{ $photo?'cse-person-has-photo':'' }} {{ $isHead?'cse-person-head':'' }}" data-dept-person @if($isHead)data-dept-head="true"@endif data-designation="{{ $designation }}" data-search="{{ $person->name.' '.$person->position.' '.$person->designation.' '.$person->specialization.($isHead?' Head of the Department':'') }}">
    @if($isCard)
        <div class="cse-card-office cse-signature-band"><span>{{ $isHead ? 'Head of the Department' : ($designation ?: 'Faculty member') }}</span><span class="cse-leader-card-mark" aria-hidden="true"></span></div>
        <div class="cse-card-main">
            @if($photo)<a class="cse-person-photo" href="{{ $profile }}" aria-label="View profile: {{ $person->name }}"><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></a>@endif
            <div class="cse-person-info min-w-0">
                <h4><a href="{{ $profile }}">{{ $person->name }}</a></h4>
                @if($isHead && filled($designation))<p class="cse-person-designation">{{ $designation }}</p>@endif
                @if(filled($person->specialization))<p class="cse-person-specialization">{{ $person->specialization }}</p>@endif
            </div>
        </div>
        <div class="cse-card-footer">
            <a class="cse-card-profile-link" href="{{ $profile }}" aria-label="View profile: {{ $person->name }}">Academic profile <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a>
            @if($person->email||$person->contact||$person->linkedin)
            <div class="cse-card-contact" data-cse-contact data-person-name="{{ $person->name }}">
                @if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}" data-contact-kind="email">Email</a>@endif
                @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}" data-contact-kind="call">Call</a>@endif
                @if($person->linkedin)<a href="{{ $person->linkedin }}" data-contact-kind="linkedin" target="_blank" rel="noopener noreferrer">LinkedIn</a>@endif
            </div>
            @endif
        </div>
    @else
        @if($photo)<a class="cse-person-photo" href="{{ $profile }}" aria-label="View profile: {{ $person->name }}"><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></a>@endif
        <div class="cse-person-info min-w-0"><h4><a href="{{ $profile }}">{{ $person->name }}</a></h4>@if(filled($designation))<p class="cse-person-designation">{{ $designation }}</p>@endif @if(filled($person->specialization))<p>{{ $person->specialization }}</p>@endif
            <div class="cse-person-actions"><a href="{{ $profile }}" aria-label="View profile: {{ $person->name }}">View profile <span aria-hidden="true">↗</span></a>@if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}">Email</a>@endif @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}">Call</a>@endif @if($person->linkedin)<a href="{{ $person->linkedin }}" target="_blank" rel="noopener noreferrer">LinkedIn ↗</a>@endif</div>
        </div>
    @endif
</article>
