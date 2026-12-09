@props(['id','person','heading','role'=>null,'message'=>null,'secondMessage'=>null,'alsoHead'=>false,'quote'=>null,'hideMessageHeading'=>false])
@php
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo');
    $hasMessage=filled($message)||filled($secondMessage)||filled($quote);
    $messageHeading=$id==='department-dean' ? 'Message from the Dean' : 'Message from the Head';
@endphp
<article id="{{ $id }}" aria-labelledby="{{ $id }}-name" class="cse-leadership-entry cse-leadership-editorial {{ $hasMessage?'cse-leadership-with-message':'' }}">
    <div class="cse-leader-identity cse-leader-profile-card {{ $photo?'cse-leader-has-photo':'' }}">
        <div class="cse-leader-card-top cse-leader-office-label"><span>{{ $heading }}</span><span class="cse-leader-card-mark" aria-hidden="true"></span></div>
        @if($photo)<div class="cse-leader-portrait-stage"><figure><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></figure></div>@endif
        <div class="cse-leader-details">@if($alsoHead)<p class="cse-leader-office">Also Head of the Department</p>@endif
            <h3 id="{{ $id }}-name">{{ $person->name }}</h3>
            @if(filled($role))<p class="cse-leader-role">{{ $role }}</p>@endif
            @if(filled($person->designation))<p class="cse-leader-designation">{{ $person->designation }}</p>@endif
        </div>
        <div class="cse-leader-action-rail">
            <a class="text-link cse-leader-profile-link" href="{{ $person->profileUrl() }}">View profile <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a>
            <x-atlas.cse-profile-contact :person="$person"/>
        </div>
    </div>
    @if($hasMessage)
        <div class="cse-leader-message cse-prose">
            @if(filled($message))<div class="cse-leader-letter">@unless($hideMessageHeading)<h4>{{ $messageHeading }}</h4>@endunless<div class="atlas-rich">{!! $message !!}</div></div>@endif
            @if(filled($secondMessage))<div class="cse-leader-letter"><h4>Message from the Head</h4><div class="atlas-rich">{!! $secondMessage !!}</div></div>@endif
            @if(blank($message)&&blank($secondMessage)&&filled($quote))<div class="cse-leader-letter"><h4>In their words</h4><blockquote>{{ $quote }}</blockquote></div>@endif
        </div>
    @endif
</article>
