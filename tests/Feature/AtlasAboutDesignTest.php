<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders a purpose-specific About page while retaining its CMS content', function (string $slug, string $kind) {
    config(['atlas.enabled' => true]);
    Page::query()->updateOrCreate(['slug' => $slug], [
        'title' => 'Review '.$slug,
        'content' => '<p>Editable source content for this page.</p>',
        'is_published' => true,
        'menu_group' => Page::GROUP_ABOUT,
    ]);

    $this->get('/'.$slug)->assertOk()
        ->assertSee('data-about-page="'.$slug.'"', false)
        ->assertSee('atlas-about-'.$kind, false)
        ->assertSee('Editable source content for this page.');
})->with([
    ['about', 'overview'],
    ['vision-mission', 'purpose'],
    ['chairmans-message', 'message'],
    ['vice-chancellors-message', 'message'],
    ['board-of-trustees', 'governance'],
    ['advisory-body', 'governance'],
    ['syndicate', 'governance'],
    ['academic-council', 'governance'],
    ['committees', 'committees'],
    ['convocation', 'convocation'],
]);
