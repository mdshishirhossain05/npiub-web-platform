@php $photo=\App\Support\Picture::from($member,'photo'); @endphp
<article class="governance-person {{ $featured?'governance-featured':'' }}">
    <a class="governance-portrait" href="{{ $member->profileUrl() }}" aria-label="{{ $member->name }}">
        @if($photo)<img src="{{ $photo }}" alt="" loading="lazy" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($member->name) }}</span>@endif
    </a>
    <div class="governance-person-copy">
        @if(filled($member->position))<p class="governance-role">{{ $member->position }}</p>@endif
        <h3><a href="{{ $member->profileUrl() }}">{{ $member->name }}</a></h3>
        @if(filled($member->designation)&&$member->designation!==$member->position)<p>{{ $member->designation }}</p>@endif
        <a class="governance-profile-link" href="{{ $member->profileUrl() }}" aria-label="View profile of {{ $member->name }}">View profile <span aria-hidden="true">↗</span></a>
    </div>
</article>
