<section class="office-document" data-office-tab="message" data-office-label="Message">
    <div class="office-document-label">Leadership message</div>
    <h2>Message from the {{ $holder->position ?: 'office head' }}</h2>
    <div class="institution-prose atlas-rich">{!! $message !!}</div>
    <div class="office-message-signature"><strong>{{ $holder->name }}</strong><span>{{ $holder->designation ?: $holder->position }}</span></div>
    @if($linked?->is_published && $sameAuthor)<a class="text-link" href="{{ url('/'.$linked->slug) }}">Read the original message ↗</a>@endif
</section>
