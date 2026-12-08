<?php

use App\Models\Page;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Disposable MySQL CI rehearsal only. Never run on production or a real backup.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (getenv('GITHUB_ACTIONS') !== 'true' || config('database.default') !== 'mysql'
    || config('database.connections.mysql.database') !== 'npiub_review'
    || config('database.connections.mysql.host') !== '127.0.0.1') {
    throw new RuntimeException('Refusing to alter a non-disposable database.');
}

$name = '2026_11_26_000001_add_public_editorial_fields';
$migration = require database_path('migrations/'.$name.'.php');
$page = Page::create([
    'title' => 'সিনথেটিক পরীক্ষার পৃষ্ঠা',
    'slug' => 'synthetic-mysql-upgrade',
    'is_published' => true,
]);
$before = $page->fresh()->getAttributes();
$migration->down();
DB::table('migrations')->where('migration', $name)->delete();
if (Artisan::call('npiub:database-review') === 0) {
    throw new RuntimeException('Expected missing migration to be detected.');
}
if (Artisan::call('migrate', ['--force' => true]) !== 0
    || Artisan::call('npiub:database-review') !== 0
    || $page->fresh()->getAttributes() !== $before
    || ! Schema::hasColumn('programs', 'entry_routes')
    || ! Schema::hasColumn('departments', 'fee_intake')
    || ! Schema::hasColumn('notices', 'pin_until')) {
    throw new RuntimeException('MySQL additive migration rehearsal failed.');
}
echo "PASS: MySQL 8 additive migration and Bangla content round trip\n";
