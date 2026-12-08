<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('checks the complete current schema without changing public records', function () {
    $page = Page::create(['title' => 'Synthetic review page', 'slug' => 'synthetic-review', 'is_published' => true]);
    $before = $page->fresh()->getAttributes();

    $this->artisan('npiub:database-review')
        ->expectsOutputToContain('pending: 0; unknown: 0')
        ->assertSuccessful();

    expect($page->fresh()->getAttributes())->toBe($before);
});

it('detects the pre-editorial schema and verifies the additive migration preserves content', function () {
    $name = '2026_11_26_000001_add_public_editorial_fields';
    $migration = require database_path('migrations/'.$name.'.php');
    $page = Page::create(['title' => 'Synthetic migration review', 'slug' => 'migration-review', 'is_published' => true]);
    $before = $page->fresh()->getAttributes();

    $migration->down();
    DB::table('migrations')->where('migration', $name)->delete();

    expect(Schema::hasColumn('programs', 'entry_routes'))->toBeFalse()
        ->and(Schema::hasColumn('departments', 'fee_intake'))->toBeFalse()
        ->and(Schema::hasColumn('notices', 'pin_until'))->toBeFalse();

    $this->artisan('npiub:database-review')
        ->expectsOutputToContain('Pending: '.$name)
        ->assertFailed();

    $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    $this->artisan('npiub:database-review')->assertSuccessful();

    expect(Schema::hasColumn('programs', 'entry_routes'))->toBeTrue()
        ->and(Schema::hasColumn('departments', 'fee_intake'))->toBeTrue()
        ->and(Schema::hasColumn('notices', 'pin_until'))->toBeTrue()
        ->and($page->fresh()->getAttributes())->toBe($before);
});
