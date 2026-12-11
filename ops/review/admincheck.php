<?php
// Read-only smoke test of the admin panel on real review data: signs in as
// the owner inside this process (no password involved), requests every GET
// admin page that needs no parameter plus the edit page of the first record
// of each resource, and reports status codes. Writes nothing.
$root = $argv[1];
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$owner = App\Models\User::where('is_owner', true)->first();
echo 'owner account: '.($owner ? 'present, active='.(int) $owner->is_active.', roles='.$owner->getRoleNames()->implode(',') : 'MISSING')."\n";
echo 'users: '.App\Models\User::count().' (active '.App\Models\User::where('is_active', true)->count().")\n";
if (! $owner) { exit(1); }

$uris = [];
foreach (Illuminate\Support\Facades\Route::getRoutes() as $r) {
    if (in_array('GET', $r->methods()) && str_starts_with($r->uri(), 'admin') && ! str_contains($r->uri(), '{') && ! str_contains($r->uri(), 'password-reset/reset')) {
        $uris[] = '/'.$r->uri();
    }
}
foreach (Filament\Facades\Filament::getPanel('admin')->getResources() as $res) {
    $model = $res::getModel();
    $rec = $res::getEloquentQuery()->first();
    if ($rec && $res::hasPage('edit')) {
        try { $uris[] = parse_url($res::getUrl('edit', ['record' => $rec]), PHP_URL_PATH); } catch (Throwable $e) {}
    }
}
$uris = array_values(array_unique($uris));
$bad = 0;
foreach ($uris as $uri) {
    $app['auth']->guard('web')->setUser($owner);
    $req = Illuminate\Http\Request::create($uri, 'GET');
    try {
        $res = $kernel->handle($req);
        $code = $res->getStatusCode();
    } catch (Throwable $e) {
        $code = 'EXC '.class_basename($e).': '.substr($e->getMessage(), 0, 160);
    }
    if (! in_array($code, [200, 302], true)) { $bad++; }
    printf("%-6s %s\n", $code, $uri);
    $kernel->terminate($req, $res ?? null);
}
echo "checked ".count($uris)." admin pages, problems: $bad\n";
