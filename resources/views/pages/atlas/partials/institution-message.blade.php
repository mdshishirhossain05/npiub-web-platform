@php
    $linkedOffices = \App\Models\Page::query()->published()->where('message_page_id', $page->id)->orderBy('sort_order')->get(['slug','title']);
@endphp
<div class="institution-review institution-message">
    @include('pages.atlas.partials.institution-path')
    @include('pages.atlas.partials.institution-heading')
    <section class="institution-story institution-message-reading">
        @if($person)
        <aside class="institution-message-person">
            <div class="board-member-photo">@if($portrait)<img src="{{ $portrait }}" alt="{{ $person->name }}" fetchpriority="high" decoding="async">@else<span aria-hidden="true">{{ \App\Support\Initials::of($person->name) }}</span>@endif</div>
            <div class="board-member-information"><p>{{ $person->position }}</p><h2>{{ $person->name }}</h2>@if($person->designation && $person->designation !== $person->position)<p class="board-member-designation">{{ $person->designation }}</p>@endif<div class="institution-message-links"><a class="text-link" href="{{ $person->profileUrl() }}">View profile ↗</a>@foreach($linkedOffices as $office)<a class="text-link" href="{{ url('/'.$office->slug) }}">{{ $office->title }} ↗</a>@endforeach</div></div>
        </aside>
        @endif
        {{-- The same reading panel the Vice-Chancellor's office uses: a
             labelled document with the message, signed by its author, and the
             author's biography beside it as a second tab when there is one. --}}
        <div class="message-reading">
            <div id="office-reading-tabs">
                <section class="office-document" data-office-tab="message" data-office-label="Message">
                    <div class="office-document-label">Leadership message</div>
                    <h2>{{ $person ? 'Message from the '.($person->position ?: 'Chairman') : $page->title }}</h2>
                    <div class="institution-prose atlas-rich">{!! $content !!}</div>
                    @if($person)<div class="office-message-signature"><strong>{{ $person->name }}</strong><span>{{ $person->designation && $person->designation !== $person->position ? $person->position.' · '.$person->designation : ($person->position ?: $person->designation) }}</span></div>@endif
                </section>
                @if($person && \App\Support\RichText::hasText($person->biography))
                    <section class="office-document" data-office-tab="profile" data-office-label="Profile">
                        <div class="office-document-label">Profile</div>
                        <h2>{{ $person->name }}</h2>
                        <div class="institution-prose atlas-rich">{!! $person->biography !!}</div>
                        <a class="text-link" href="{{ $person->profileUrl() }}">Full profile ↗</a>
                    </section>
                @endif
            </div>
        </div>
    </section>
    @include('pages.atlas.partials.institution-related')
</div>
