@props(['person','role','message'=>null,'secondMessage'=>null,'quote'=>null])
@php
    $media=$person->getFirstMedia('photo') ?: $person->canonical()->getFirstMedia('photo');
    $photo=app()->environment('local','testing') && $media && preg_match('/^portrait-[1-6]\.jpg$/i',$media->file_name) ? null : \App\Support\Picture::from($person,'photo');
@endphp
<article class="dept-leader {{ $photo ? 'dept-leader-with-photo' : 'dept-leader-no-photo' }}">
    <div class="dept-leader-person">
        @if($photo)<figure><img src="{{ $photo }}" alt="{{ $person->name }}" loading="lazy" decoding="async"></figure>@endif
        <div class="dept-leader-name"><span class="small-tag">{{ $role }}</span><h3>{{ $person->name }}</h3><p>{{ $person->designation ?: $person->position }}</p><a href="{{ $person->profileUrl() }}" class="text-link">View profile ↗</a></div>
    </div>
    @if(filled($message)||filled($secondMessage)||filled($quote))
        <div class="dept-leader-letter">
            @if(filled($message))<div class="atlas-rich">{!! $message !!}</div>@endif
            @if(filled($secondMessage))<h4>Message from the Head</h4><div class="atlas-rich">{!! $secondMessage !!}</div>@endif
            @if(blank($message)&&blank($secondMessage)&&filled($quote))<blockquote>{{ $quote }}</blockquote>@endif
        </div>
    @endif
</article>
