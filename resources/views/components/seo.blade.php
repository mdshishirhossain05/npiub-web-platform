@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'publishedTime' => null,
])

@php
    $siteName = config('app.name');
    $title = $title ?: $siteName;
    $description = \Illuminate\Support\Str::limit(
        trim((string) ($description ?: 'NPI University of Bangladesh — a private university in Singair, Manikganj, offering degrees in engineering, business and the arts.')),
        160,
        '…',
        preserveWords: true,
    );
    $url = url()->current();
    $ogImage = $image ?: \App\Support\Crest::full();
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@if (request()->routeIs('design.atlas', 'design.studio'))
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href="{{ url('/') }}">
@else
    <link rel="canonical" href="{{ $url }}">
@endif

{{-- Open Graph --}}
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
@if ($publishedTime)
    <meta property="article:published_time" content="{{ $publishedTime }}">
@endif

{{-- Twitter --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $ogImage }}">

{{-- Organization JSON-LD --}}
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollegeOrUniversity',
    'name' => $siteName,
    'url' => url('/'),
    'logo' => $ogImage,
    'email' => \App\Models\SiteSetting::get('contact', 'email'),
    'telephone' => \App\Models\SiteSetting::get('contact', 'phone'),
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => \App\Models\SiteSetting::get('contact', 'address'),
        'addressCountry' => 'BD',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}
</script>
@stack('schema')
