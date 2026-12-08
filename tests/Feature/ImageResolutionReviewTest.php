<?php

use App\Models\Slider;
use App\Support\LosslessMediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

it('flags undersized hero originals without modifying the media record', function () {
    $media = new Media;
    $media->forceFill([
        'model_type' => Slider::class, 'model_id' => 1,
        'uuid' => '59395f00-608d-49df-bbf0-60501505086a',
        'collection_name' => 'image', 'name' => 'test', 'file_name' => 'test.png',
        'mime_type' => 'image/png', 'disk' => 'public', 'size' => 10,
        'manipulations' => [], 'custom_properties' => [],
        'generated_conversions' => [], 'responsive_images' => [],
    ])->save();

    $before = $media->fresh()->getAttributes();
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVQIHQEBAP8AAAAAAQAB9pYXuAAAAABJRU5ErkJggg==');
    $this->mock(LosslessMediaStorage::class)->shouldReceive('readOriginal')->once()->andReturn($png);
    $this->artisan('media:review-resolution')->expectsOutputToContain('below minimum')->assertSuccessful();
    expect($media->fresh()->getAttributes())->toBe($before);
});
