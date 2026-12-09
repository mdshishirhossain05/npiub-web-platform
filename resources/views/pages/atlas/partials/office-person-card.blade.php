@php
    $photo = $officePhoto($member);
    $lead = $lead ?? false;
@endphp
<article class="office-person-card {{ $lead ? 'office-lead' : 'office-staff-person' }} {{ !$photo ? 'office-person-text-only' : '' }}">
    @if($lead)<div class="office-person-caption"><span class="office-status-mark" aria-hidden="true"></span> Office head</div>@endif
    <div class="office-person-identity">
        @if($photo)<a class="office-person-portrait" href="{{ $member->profileUrl() }}" aria-label="{{ $member->name }}"><img src="{{ $photo }}" alt="" @if(!$lead) loading="lazy" @endif decoding="async"></a>
        @else<div class="office-person-avatar" aria-hidden="true">{{ \App\Support\Initials::of($member->name) }}</div>@endif
        <div class="office-person-name">
            @if($lead)<h2><a href="{{ $member->profileUrl() }}">{{ $member->name }}</a></h2>@else<h3><a href="{{ $member->profileUrl() }}">{{ $member->name }}</a></h3>@endif
            @if($member->position)<p class="office-person-role">{{ $member->position }}</p>@endif
            @if($member->designation && $member->designation !== $member->position)<p class="office-person-designation">{{ $member->designation }}</p>@endif
        </div>
    </div>
    @include('pages.atlas.partials.office-contact',['member'=>$member])
    <a class="office-person-action" href="{{ $member->profileUrl() }}">View full profile <span aria-hidden="true">↗</span></a>
</article>
