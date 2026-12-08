<?php

return [
    // Opt-in only, on an isolated environment with persistent private storage.
    'automatic' => env('LOSSLESS_MEDIA_AUTOMATIC', false),
    'delivery' => env('LOSSLESS_MEDIA_DELIVERY', false),
];
