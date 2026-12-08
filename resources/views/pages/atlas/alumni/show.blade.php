<x-atlas.layout :title="$person->name">
@php
        $accent = $person->department?->accent() ?: '#0f5a34';
        $photo = $person->getFirstMediaUrl('photo') ?: null;
        $initials = \App\Support\Initials::of($person->name);
        $role = $person->current_position ?: trim(collect([$person->designation, $person->company])->filter()->implode(', '));
        $dept = $person->department?->name ?: $person->department_label;
        $meta = collect([
            $person->batch ? 'Batch '.$person->batch : null,
            $person->graduation_year ? 'Class of '.$person->graduation_year : null,
        ])->filter();
        // WhatsApp sat in the panel beside the email and the two social
        // links, under a section headed "Contact & visibility", and was the
        // only one of the four that reached no page.
        $socials = array_filter([
            'LinkedIn' => $person->linkedin, 'Facebook' => $person->facebook,
            'WhatsApp' => \App\Support\Dial::whatsapp($person->whatsapp),
            'Email' => \App\Support\Dial::mailto($person->email),
        ]);
        // Their words, or none — the same rule the home page uses.
        $quote = \App\Support\OwnWords::quote($person->testimonial, $person->name);
        // Treat "empty" rich-text (e.g. "<p></p>", &nbsp;) as blank so empty
        // sections don't render just a heading.
        $hasText = fn ($v) => filled(trim(preg_replace('/\x{00a0}|&nbsp;/u', ' ', strip_tags((string) $v))));
        // A seeder narrated a career for every graduate whose biography was
        // empty, and credited each of them with the same three achievements.
        // Those paragraphs are not theirs, so the sections stay closed until
        // the university writes something real.
        $bio = \App\Support\OwnWords::prose($person->bio);
        $achievements = \App\Support\OwnWords::prose($person->achievements);
        $hasBio = $hasText($bio);
        $hasAch = $hasText($achievements);
    @endphp
<x-atlas.cover :title="$person->name" :label="$dept?$dept.' · Alumnus':'Alumnus'" :intro="$role" :image="$photo" :portrait="true" parent="Alumni" :parent-url="url('/alumni')" :facts="$meta->values()->all()"><div class="atlas-profile-actions">@foreach($socials as $label=>$url)<a href="{{ $url }}" class="text-link" @if($label!=='Email')target="_blank" rel="noopener"@endif>{{ $label }} ↗</a>@endforeach</div></x-atlas.cover><section class="atlas-pad atlas-article-body atlas-alumni-profile">@if($quote!=='')<blockquote class="atlas-alumni-quote">{{ $quote }}</blockquote>@endif @if($hasBio)<article class="atlas-rich"><h2>Biography</h2>{!! $bio !!}</article>@endif @if($hasAch)<article class="atlas-rich"><h2>Achievements</h2>{!! $achievements !!}</article>@endif @unless($quote!==''||$hasBio||$hasAch)<p>Explore other graduates of the university.</p>@endunless <a class="text-link" href="/alumni">All alumni ↗</a></section></x-atlas.layout>