@php
    $kind = match($page->slug) {
        'about' => 'overview',
        'vision-mission' => 'purpose',
        'chairmans-message', 'vice-chancellors-message' => 'message',
        'board-of-trustees', 'advisory-body', 'syndicate', 'academic-council' => 'governance',
        'committees' => 'committees',
        'convocation' => 'convocation',
        default => 'overview',
    };
    $person = $kind === 'message' && $page->featurePerson?->is_active ? $page->featurePerson : null;
    $roster = $kind === 'governance' ? $page->rosterPeople() : collect();
    if ($roster instanceof \Illuminate\Database\Eloquent\Collection) {
        $roster->load(['media', 'samePerson.media']);
    }
    $banner = \App\Support\Picture::from($page,'banner');
    $portrait = $person ? \App\Support\Picture::from($person,'photo') : null;
    $related = \App\Models\Page::query()->published()->where('menu_group', \App\Models\Page::GROUP_ABOUT)
        ->where('show_in_menu',true)->where('id','!=',$page->id)->orderBy('sort_order')->orderBy('title')->get(['id','title','slug','excerpt']);
    $content = $kind === 'message' && filled($person?->home_message) ? $person->home_message : $page->content;
    // These three legacy CMS pages contain historical membership tables.
    // Keep the original records intact; the live roster is authoritative.
    if ($roster->isNotEmpty() && in_array($page->slug, ['board-of-trustees', 'advisory-body', 'syndicate'], true)) {
        $content = preg_replace('/<table\b[^>]*>.*?<\/table>/is', '', (string) $content);
    }
    $label = $page->eyebrow ?: match($kind) {
        'overview'=>'The university', 'purpose'=>'Our purpose', 'message'=>'University leadership',
        'governance'=>'University governance', 'committees'=>'Institutional committees', 'convocation'=>'University ceremonies',
    };
    $description = $page->meta_description ?: \Illuminate\Support\Str::limit(trim(strip_tags((string)($page->excerpt ?: $content))),155);
@endphp
<x-atlas.layout :title="$page->seoTitle()" :description="$description">
@if($page->slug === 'about')
<div data-about-page="{{ $page->slug }}" class="atlas-about-overview">@include('pages.atlas.partials.institution-overview')</div>
@elseif($kind === 'governance')
<div data-about-page="{{ $page->slug }}" class="atlas-about-governance">@include('pages.atlas.partials.institution-board')</div>
@elseif($kind === 'message')
<div data-about-page="{{ $page->slug }}" class="atlas-about-message">@include('pages.atlas.partials.institution-message')</div>
@else
<div data-about-page="{{ $page->slug }}" class="atlas-about-{{ $kind }}">@include('pages.atlas.partials.institution-section')</div>
@endif
</x-atlas.layout>
