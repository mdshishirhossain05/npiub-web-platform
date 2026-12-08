<?php

use App\Filament\Widgets\MediaReviewStats;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\SiteSetting;
use App\Support\MediaReviewSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('does not expose images from inactive galleries on the homepage', function () {
    $hidden = GalleryAlbum::create(['title' => 'Hidden album', 'slug' => 'hidden-album', 'is_active' => false]);
    $visible = GalleryAlbum::create(['title' => 'Visible album', 'slug' => 'visible-album', 'is_active' => true]);
    GalleryImage::create(['gallery_album_id' => $hidden->id, 'title' => 'Hidden photo']);
    $photo = GalleryImage::create(['gallery_album_id' => $visible->id, 'title' => 'Visible photo']);

    $this->get('/')->assertOk()->assertViewHas('galleryImages', fn ($items) => $items->pluck('id')->all() === [$photo->id]);
});

it('escapes script termination in organization JSON-LD', function () {
    SiteSetting::create(['group' => 'contact', 'key' => 'address', 'value' => '</script><script>review_marker</script>', 'type' => 'text']);
    $this->get('/')->assertOk()->assertDontSee('</script><script>review_marker</script>', false);
});

it('reports an empty media inventory and hides administrative stats from guests', function () {
    expect(MediaReviewSummary::counts())->toBe(['images' => 0, 'bytes' => 0, 'prepared' => 0, 'potential_savings' => 0])
        ->and(MediaReviewStats::canView())->toBeFalse();
});
