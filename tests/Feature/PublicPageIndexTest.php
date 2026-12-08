<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists published CMS pages in the catalogue and sitemap and excludes drafts', function () {
    Page::create(['title' => 'Library reading room', 'slug' => 'reading-room', 'is_published' => true]);
    Page::create(['title' => 'Library draft', 'slug' => 'reading-draft', 'is_published' => false]);

    $this->get('/navigation/pages?q=Library')
        ->assertOk()
        ->assertSee('Library reading room')
        ->assertDontSee('Library draft');

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/reading-room')
        ->assertDontSee('/reading-draft');
});

it('only advertises admission detail URLs while their CMS page is published', function () {
    $page = Page::query()->where('slug', 'admission-undergraduate')->first();
    if ($page) {
        $page->update(['is_published' => false]);
    } else {
        $page = Page::create(['title' => 'Undergraduate requirements', 'slug' => 'admission-undergraduate', 'is_published' => false]);
    }

    $this->get('/admission-undergraduate')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/admission-undergraduate');
    $page->update(['is_published' => true]);
    $this->get('/admission-undergraduate')->assertOk();
    $this->get('/sitemap.xml')->assertOk()->assertSee('/admission-undergraduate');
    $page->update(['is_published' => false]);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('/admission-undergraduate');
});
