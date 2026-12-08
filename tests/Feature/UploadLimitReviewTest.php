<?php

use App\Support\UploadLimit;

it('honours the actual media library ceiling in the admin upload form', function () {
    config(['media-library.max_file_size' => 1024]);
    expect(UploadLimit::kilobytes())->toBe(1);

    config(['media-library.max_file_size' => 1024 * 1024]);
    expect(UploadLimit::kilobytes())->toBeLessThanOrEqual(1024);
});
