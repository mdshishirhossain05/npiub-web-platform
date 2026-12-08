<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders editorial section text from the CMS in the Atlas design', function (string $slug, string $path) {
    config(['atlas.enabled' => true]);
    Page::query()->updateOrCreate(['slug' => $slug], [
        'title' => 'Updated editorial heading',
        'eyebrow' => 'Updated editorial label',
        'excerpt' => 'Updated editorial introduction.',
        'is_published' => true,
    ]);

    $this->get($path)->assertOk()
        ->assertSee('Updated editorial heading')
        ->assertSee('Updated editorial label')
        ->assertSee('Updated editorial introduction.');
})->with([
    ['news', '/news'],
    ['notices', '/notices'],
    ['events', '/events'],
    ['research', '/research'],
    ['alumni', '/alumni'],
    ['downloads', '/downloads'],
    ['galleries', '/galleries'],
    ['faculty', '/faculty'],
    ['faculty-deans', '/faculty/deans'],
    ['administration', '/administration'],
    ['academics', '/academics'],
    ['contact', '/contact'],
]);
