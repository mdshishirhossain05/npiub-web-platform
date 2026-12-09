@php
    $photo = $officePhoto($holder);
    $hasContact = filled($holder->office_room) || filled($holder->office_hours) || filled($holder->email) || filled($holder->contact) || filled($holder->linkedin);
@endphp
<section class="office-leadership-feature" aria-labelledby="office-head-name">
    <article class="office-lead office-leadership-composition {{ $photo ? 'office-leadership-with-photo' : 'office-leadership-no-photo' }} {{ $hasContact ? 'office-leadership-with-contact' : '' }}">
        @if($photo)
            <figure class="office-leadership-portrait">
                <img src="{{ $photo }}" alt="{{ $holder->name }}" decoding="async" fetchpriority="high">
            </figure>
        @endif
        <div class="office-leadership-identity">
            <span class="institution-eyebrow"><i></i>Office head</span>
            <h2 id="office-head-name">{{ $holder->name }}</h2>
            @if(filled($holder->position))<p class="office-leadership-role">{{ $holder->position }}</p>@endif
            @if(filled($holder->designation) && $holder->designation !== $holder->position)<p class="office-leadership-designation">{{ $holder->designation }}</p>@endif
            <a class="office-leadership-profile" href="{{ $holder->profileUrl() }}">View full profile <span aria-hidden="true">↗</span></a>
        </div>
        @if($hasContact)
            <div class="office-leadership-contact">
                <h3>Office &amp; contact</h3>
                @include('pages.atlas.partials.office-contact',['member'=>$holder])
            </div>
        @endif
    </article>
</section>
