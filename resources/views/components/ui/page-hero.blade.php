@props(['title' => null, 'eyebrow' => null, 'intro' => null, 'breadcrumbs' => [], 'section' => null])

@php
    // The wording passed in is the fallback; whatever an editor has written
    // for this section in the admin panel wins over it.
    $hero = \App\Support\SectionPages::heading($section, $title, $eyebrow, $intro);
@endphp

<section class="relative overflow-hidden border-b" style="background:var(--band);border-color:var(--line)">
    <img src="{{ \App\Support\Crest::at(300) }}" alt="" class="pointer-events-none absolute -right-16 top-1/2 hidden -translate-y-1/2 sm:block" style="width:300px;opacity:.055;filter:grayscale(1)">
    <div class="wrap py-16 lg:py-20" data-reveal>
        @if (! empty($breadcrumbs))
            <x-ui.breadcrumbs :items="$breadcrumbs" />
        @endif
        @if ($hero['eyebrow'])
            <span class="glabel mt-7">{{ $hero['eyebrow'] }}</span>
        @endif
        <h1 class="mt-4 max-w-4xl text-4xl font-semibold tracking-tight sm:text-5xl lg:text-[3.4rem]" style="color:var(--ink)">{{ $hero['title'] }}</h1>
        <div class="mt-6 h-[3px] w-16" style="background:var(--gold-soft)"></div>
        @if ($hero['intro'])
            <p class="mt-6 max-w-2xl text-lg leading-relaxed" style="color:var(--ink-soft)">{{ $hero['intro'] }}</p>
        @endif
        {{ $slot }}
    </div>
</section>
