<?php

use App\Models\Page;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('uses the live governance roster instead of its historical rich text table', function () {
    config(['atlas.enabled' => true]);
    Page::query()->updateOrCreate(['slug' => 'board-of-trustees'], [
        'title' => 'Board of Trustees',
        'content' => '<p>Preserved introduction.</p><table><tr><td>Archived roster entry</td></tr></table>',
        'roster_type' => Person::TYPE_TRUSTEE,
        'is_published' => true,
    ]);
    Person::query()->create([
        'name' => 'Synthetic active member',
        'slug' => 'synthetic-active-member',
        'type' => Person::TYPE_TRUSTEE,
        'position' => 'Member',
        'is_active' => true,
    ]);
    Person::query()->create([
        'name' => 'Synthetic inactive member',
        'slug' => 'synthetic-inactive-member',
        'type' => Person::TYPE_TRUSTEE,
        'position' => 'Member',
        'is_active' => false,
    ]);

    $this->get('/board-of-trustees')->assertOk()
        ->assertSee('Synthetic active member')
        ->assertSee('Preserved introduction.')
        ->assertDontSee('Archived roster entry')
        ->assertDontSee('Synthetic inactive member');
    expect(Page::where('slug', 'board-of-trustees')->firstOrFail()->content)->toContain('Archived roster entry');
});

it('renders the featured active person CMS message before fallback content', function () {
    config(['atlas.enabled' => true]);
    $person = Person::query()->create([
        'name' => 'Synthetic chair',
        'slug' => 'synthetic-chair',
        'type' => Person::TYPE_TRUSTEE,
        'position' => 'Chairman',
        'home_message' => '<p>Current leadership message.</p>',
        'is_active' => true,
    ]);
    Page::query()->updateOrCreate(['slug' => 'chairmans-message'], [
        'title' => 'Chairman message',
        'template' => 'leadership-message',
        'feature_person_id' => $person->id,
        'content' => '<p>Fallback editorial text.</p>',
        'is_published' => true,
    ]);

    $this->get('/chairmans-message')->assertOk()
        ->assertSee('Synthetic chair')
        ->assertSee('Current leadership message.')
        ->assertDontSee('Fallback editorial text.');
});
