{{--
    The one directory card for people: Faculty, Administration, Advisory
    Council, Board of Trustees, Syndicate and Academic Council.

    Image-led by design: a portrait of fixed proportion and three lines only:
    name, designation, then department (or office / seat). Everything else
    lives on the profile. The whole card opens the profile (the name is the
    link; its ::after covers the card), and "View profile" is the visible
    promise of that. Email, phone and LinkedIn sit in a "more" (three-dot)
    menu, a native <details>, rendered only when the record has them and kept
    above the card link so they stay usable. It needs no script, so it also
    survives Livewire re-renders of the directory.

    Props
      person    App\Models\Person
      eyebrow   department / office / seat, shown under the designation
      title     position line; defaults to designation, then position
      meta      accepted for old call sites; not shown on the card
      quote     accepted for old call sites; not shown on the card
      featured  larger leadership presentation
      heading   heading element for the name (h2 | h3 | h4)
      sizes     sizes attribute for the portrait
      eager     load the portrait eagerly (first row on a page)
--}}
@props([
    'person',
    'eyebrow' => null,
    'title' => null,
    'meta' => null,
    'quote' => null,
    'featured' => false,
    'heading' => 'h3',
    'sizes' => null,
    'eager' => false,
])
@php
    $photo = \App\Support\Picture::portrait($person, 'photo');
    $url = $person->profileUrl();
    $title = $title ?? ($person->designation ?: $person->position);
    $eyebrow = filled($eyebrow) && trim((string) $eyebrow) !== trim((string) $title) ? $eyebrow : null;
    $heading = in_array($heading, ['h2', 'h3', 'h4'], true) ? $heading : 'h3';
    $sizes = $sizes ?? ($featured
        ? '(max-width: 759px) 92vw, 420px'
        : '(max-width: 559px) 46vw, (max-width: 1023px) 31vw, 320px');
    $email = $person->email ? \App\Support\Dial::mailto($person->email) : null;
    $phone = $person->contact ? \App\Support\Dial::tel($person->contact) : null;
    $linkedin = trim((string) $person->linkedin);
    $linkedin = match (true) {
        $linkedin === '' => null,
        (bool) preg_match('#^https?://#i', $linkedin) => $linkedin,
        (bool) preg_match('#^(www\.)?linkedin\.com/#i', $linkedin) => 'https://'.$linkedin,
        default => null,
    };
@endphp
<article {{ $attributes->class(['profile-card', 'profile-card--featured' => $featured]) }}>
    <div class="profile-card__media" data-shape="{{ $photo['shape'] ?? 'none' }}">
        @if($photo)
            <img src="{{ $photo['src'] }}"
                 @if($photo['srcset']) srcset="{{ $photo['srcset'] }}" sizes="{{ $sizes }}" @endif
                 @if($photo['width'] && $photo['height']) width="{{ $photo['width'] }}" height="{{ $photo['height'] }}" @endif
                 alt="" @if($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
        @else
            <span class="profile-card__initials" aria-hidden="true">{{ \App\Support\Initials::of($person->name) }}</span>
        @endif
    </div>
    <div class="profile-card__body">
        <{{ $heading }} class="profile-card__name"><a class="profile-card__link" href="{{ $url }}">{{ $person->name }}</a></{{ $heading }}>
        @if(filled($title))<p class="profile-card__title">{{ $title }}</p>@endif
        @if($eyebrow)<p class="profile-card__unit">{{ $eyebrow }}</p>@endif
        <div class="profile-card__actions">
            <span class="profile-card__cta" aria-hidden="true">View profile<svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5"/></svg></span>
            @if($email || $phone || $linkedin)
                <details class="profile-card__more">
                    <summary aria-label="Contact options for {{ $person->name }}" title="Contact options"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.9"/><circle cx="12" cy="12" r="1.9"/><circle cx="19" cy="12" r="1.9"/></svg></summary>
                    <ul class="profile-card__contact" aria-label="Contact {{ $person->name }}">
                        @if($email)<li><a href="{{ $email }}"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>Email</a></li>@endif
                        @if($phone)<li><a href="{{ $phone }}"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h3.5l1.6 4.2-2.2 1.4a11 11 0 0 0 6.5 6.5l1.4-2.2L20 15.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4Z"/></svg>Call</a></li>@endif
                        @if($linkedin)<li><a href="{{ $linkedin }}" rel="noopener" target="_blank"><svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor" aria-hidden="true"><path d="M6.5 8.8H3.6V20h2.9V8.8ZM5 4a1.7 1.7 0 1 0 0 3.4A1.7 1.7 0 0 0 5 4Zm15.4 9.3c0-3-1.6-4.7-4-4.7-1.8 0-2.7 1-3.1 1.7V8.8h-2.9V20h2.9v-5.9c0-1.6.6-2.8 2.1-2.8s1.9 1.2 1.9 2.9V20h3l.1-6.7Z"/></svg>LinkedIn<span class="sr-only"> (opens in a new tab)</span></a></li>@endif
                    </ul>
                </details>
            @endif
        </div>
    </div>
</article>
