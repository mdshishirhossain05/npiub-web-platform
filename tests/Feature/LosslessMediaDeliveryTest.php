<?php

use App\Support\LosslessMediaDelivery as Delivery;
use App\Support\LosslessMediaStorage;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32))]);
});

function deliveryFixture(): Media
{
    $media = new Media;
    $media->forceFill([
        'model_type' => App\Models\Person::class, 'model_id' => 1,
        'uuid' => '59395f00-608d-49df-bbf0-60501505086a',
        'collection_name' => 'photo', 'name' => 'test', 'file_name' => 'test.png',
        'mime_type' => 'image/png', 'disk' => 'public', 'conversions_disk' => 'public',
        'size' => 10, 'manipulations' => [], 'custom_properties' => [],
        'generated_conversions' => [], 'responsive_images' => [],
    ]);
    $media->save();
    $media->setCustomProperty(Delivery::KEY, [
        'status' => 'optimized', 'uuid' => $media->uuid,
        'path' => $media->getPathRelativeToRoot(), 'mime' => 'image/png',
        'original_bytes' => 10, 'delivery_bytes' => 4,
        'original_sha256' => hash('sha256', '0123456789'),
        'delivery_sha256' => hash('sha256', 'abcd'),
    ])->save();

    return $media;
}

it('rejects unsigned URLs and disables delivery by default', function () {
    $media = deliveryFixture();
    $url = Delivery::url($media);
    config(['lossless-media.delivery' => false]);
    $this->get($url)->assertNotFound();
    config(['lossless-media.delivery' => true]);
    $this->get(route('lossless-media.show', ['media' => $media->id, 'sha' => hash('sha256', 'abcd')]))->assertForbidden();
});

it('serves a verified signed derivative and supports conditional caching', function () {
    $media = deliveryFixture();
    config(['lossless-media.delivery' => true]);
    $storage = $this->mock(LosslessMediaStorage::class);
    $storage->shouldReceive('readOriginal')->twice()->andReturn('0123456789');
    $storage->shouldReceive('readDerivative')->twice()->with(hash('sha256', 'abcd'))->andReturn('abcd');
    $url = Delivery::url($media);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent('abcd');
    $this->get($url, ['If-None-Match' => '"'.hash('sha256', 'abcd').'"'])->assertStatus(304);
});

it('falls back when the source is changed and rejects private records', function () {
    $media = deliveryFixture();
    config(['lossless-media.delivery' => true]);
    $storage = $this->mock(LosslessMediaStorage::class);
    $storage->shouldReceive('readOriginal')->once()->andReturn('changed!!!');
    $storage->shouldReceive('readDerivative')->never();
    $this->get(Delivery::url($media))->assertRedirect($media->getUrl());
    $media->disk = 'local';
    expect(Delivery::manifest($media))->toBeNull();
});
