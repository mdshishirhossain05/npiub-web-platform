<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\SectionPages;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        // A section's heading row is not a page of its own, so its slug is
        // not an address. See SectionPages::isHeading().
        abort_if(SectionPages::isHeading($slug), 404);

        $page = Page::query()->where('slug', $slug)->where('is_published', true)->firstOrFail();

        // The section root is this page (if it has children) or its parent.
        $sectionRoot = $page->children()->exists() ? $page : $page->parent;

        $siblings = $sectionRoot
            ? $sectionRoot->children()->get()->prepend($sectionRoot)
            : collect();

        $aboutPages = ['about', 'vision-mission', 'chairmans-message', 'vice-chancellors-message', 'board-of-trustees', 'advisory-body', 'syndicate', 'academic-council', 'committees', 'convocation'];
        $template = config('atlas.enabled')
            ? match (true) {
                in_array($slug, $aboutPages, true) => 'pages.atlas.about',
                $slug === 'academic-information' => 'pages.atlas.academic-hub',
                $page->menu_group === Page::GROUP_OFFICES => 'pages.atlas.office',
                default => 'pages.atlas.page',
            }
            : 'pages.page';

        return view($template, [
            'page' => $page,
            'sectionRoot' => $sectionRoot,
            'siblings' => $siblings,
        ]);
    }
}
