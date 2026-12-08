@props(['title','description'=>''])
@php $chrome=\App\Support\AtlasChrome::data(); @endphp
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<x-seo :title="$title.' — '.config('app.name')" :description="$description"/>
<link rel="icon" href="{{ asset('favicon.ico') }}">
@vite(['resources/css/atlas.css','resources/js/npiub/atlas.ts'])
@livewireStyles
</head><body><div class="atlas atlas-interior"><a href="#main" class="skip-link">Skip to content</a>
<div id="atlas-header-mount"><header class="atlas-header"><a class="atlas-brand" href="{{ $chrome['homeUrl'] }}"><img src="{{ $chrome['crest'] }}" alt="University crest"><div><strong>NPI UNIVERSITY</strong><span>OF BANGLADESH</span></div></a><a href="{{ route('navigation.directory') }}">Site directory ↗</a></header><nav class="atlas-main-nav" aria-label="Main navigation">@foreach($chrome['groups'] as $i=>$g)<a href="{{ $g['url']==='#'?route('navigation.directory').'#menu-'.($i+1):$g['url'] }}">{{ $g['label'] }}</a>@endforeach</nav></div>
<main id="main" tabindex="-1">{{ $slot }}</main>
<div id="atlas-footer-mount"><footer class="atlas-footer atlas-pad"><p>NPI University of Bangladesh</p><p>{{ $chrome['contact']['address'] }}</p><a href="{{ route('navigation.directory') }}">Site directory</a> · <a href="{{ route('contact') }}">Contact</a></footer></div>
</div><script id="atlas-chrome-data" type="application/json">{!! json_encode($chrome,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>@livewireScripts
</body></html>
