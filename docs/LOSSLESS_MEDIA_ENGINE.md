# V6.2 — Lossless-first media engine: implementation contract

Baseline: Open Fold V6.1, commit f15fe26f0c0bea8519053054a53d9034aa69ecce.
Work in feature/lossless-media-engine only; do not deploy to staging or production until reviewed.

## Audit findings
- Slider::registerMediaConversions produces resized WebP files at quality 82. These are delivery derivatives, not pixel-identical originals.
- GalleryImage produces a 500px thumbnail and a 1280px large derivative; the large version is not necessarily full resolution.
- The Spatie optimizer configuration includes JPEG quality 85, metadata stripping, PNG quantization and lossy WebP/AVIF settings. Do not apply these to strict lossless masters.
- Spatie's file size cap is 10 MiB; UploadLimit currently derives its cap from PHP limits, not all upload-layer limits.
- Staging has GD installed, but the necessary lossless codec tooling and color-managed verification are not yet established.
- Existing legacy media import uses preservingOriginal(), but no independent original hash manifest was verified.

## Non-negotiable acceptance rules
1. Keep the exact uploaded bytes, SHA-256 and all metadata in an immutable original object. Do not replace it even when a smaller copy is possible.
2. A full-resolution optimized copy must be strictly smaller, preserve decoded samples, alpha, dimensions, orientation and ICC/color interpretation. Preserve required metadata. Reject unsupported formats, frames, bit depths or profiles unless they can be verified end to end.
3. JPEG: evaluate coefficient-preserving entropy optimization without metadata stripping or recompression. PNG: evaluate reversible lossless compression without quantization. Verify every candidate; otherwise serve the unchanged original. Do not promise any fixed savings.
4. Smaller-width delivery derivatives are separate objects and are never called pixel-identical. Do not serve a resized image as the full-resolution version. Any responsive resizing policy needs owner approval under the strict resolution requirement.
5. No quality-factor compression for strict lossless masters. Do not silently enable lossy fallback.
6. Improve speed with cacheable versioned URLs, lazy loading outside the viewport, priority loading only for the active hero, correct dimensions, deferred gallery originals and bandwidth measurements. Full-resolution cold requests may still be large.
7. Perform conversion and verification outside the upload request in a bounded job. Preserve the original on errors. No synchronous batch migration, deletion or production changes.
8. Before deployment, test real 8–10 MB images and fixtures with EXIF orientation, ICC, alpha, 16-bit data and animation; test rejection, missing files, timeouts, disk usage, and cache behavior. Measure cold/warm performance on desktop and mobile.

## First implementation increment
The read-only inventory command reports original image presence and size mismatches without mutating media or database records.

    php artisan media:audit-integrity --limit=100

File-size equality is not cryptographic or pixel-level verification. Run on an authorized staging copy first. Integration tests, lossless codecs, pixel/profile verifier, original manifest, delivery integration and performance measurements are still pending.
