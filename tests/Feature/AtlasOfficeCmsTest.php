<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders an office from its active assigned people and its own CMS content', function () {
    config(['atlas.enabled' => true]);
    $office = Page::query()->updateOrCreate(['slug' => 'office-registrar'], [
        'title' => 'Synthetic registrar office',
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
        'content' => '<p>Current office services.</p>',
    ]);
    foreach ([
        ['name' => 'Synthetic head', 'slug' => 'synthetic-head', 'is_office_head' => true, 'is_active' => true, 'home_message' => '<p>Current office head message.</p>'],
        ['name' => 'Synthetic staff', 'slug' => 'synthetic-staff', 'is_office_head' => false, 'is_active' => true],
        ['name' => 'Synthetic inactive staff', 'slug' => 'synthetic-inactive-staff', 'is_office_head' => false, 'is_active' => false],
    ] as $fields) {
        Person::query()->create(array_merge(['type' => Person::TYPE_OFFICER, 'office_page_id' => $office->id, 'position' => 'Officer'], $fields));
    }
    $this->get('/office-registrar')->assertOk()
        ->assertSee('Current office services.')
        ->assertSee('Synthetic head')
        ->assertSee('Current office head message.')
        ->assertSee('Synthetic staff')
        ->assertDontSee('Synthetic inactive staff');
});

it('does not render an invented office holder for an unassigned office', function () {
    config(['atlas.enabled' => true]);
    Page::query()->updateOrCreate(['slug' => 'office-pro-vc'], [
        'title' => 'Office of the Pro-Vice-Chancellor',
        'menu_group' => Page::GROUP_OFFICES,
        'is_published' => true,
        'content' => '<p>Office description.</p>',
    ]);
    $this->get('/office-pro-vc')->assertOk()
        ->assertSee('Office description.')
        ->assertDontSee('class="office-lead"', false);
});
