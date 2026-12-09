@props(['id','person','heading','role'=>null,'message'=>null,'secondMessage'=>null,'alsoHead'=>false,'quote'=>null,'hideMessageHeading'=>false])
@php
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo');
    $hasMessage=filled($message)||filled($secondMessage)||filled($quote);
    $messageHeading=$id==='department-dean' ? 'Message from the Dean' : 'Message from the Head';
@endphp
<article id="{{ $id }}" aria-labelledby="{{ $id }}-name" class="cse-leadership-entry cse-leadership-editorial {{ $hasMessage?'cse-leadership-with-message':'' }}">
    <div class="cse-leader-identity {{ $photo?'cse-leader-has-photo':'' }}">
        @if($photo)<figure><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></figure>@endif
        <div class="cse-leader-details"><p class="cse-leader-office">{{ $heading }}@if($alsoHead) &amp; Head of the Department @endif</p>
            <h3 id="{{ $id }}-name">{{ $person->name }}</h3>
            @if(filled($role))<p class="cse-leader-role">{{ $role }}</p>@endif
            @if(filled($person->designation))<p class="cse-leader-designation">{{ $person->designation }}</p>@endif
            <a class="text-link" href="{{ $person->profileUrl() }}">View profile <span aria-hidden="true">↗</span></a>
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
