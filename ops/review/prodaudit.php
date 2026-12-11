<?php

// Read-only: compares table row counts and latest timestamps between the live
// database and the review database. Prints no credentials.
// Usage: php prodaudit.php <prod .env or ""> <review .env> <wp-config.php>

function env_file(string $path): array
{
    $out = [];
    if ($path === '' || ! is_file($path)) {
        return $out;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) {
            $out[$m[1]] = trim($m[2], "\"'");
        }
    }

    return $out;
}

function wp_config(string $path): array
{
    if (! is_file($path)) {
        return [];
    }
    $src = file_get_contents($path);
    $get = fn ($k) => preg_match("/define\(\s*['\"]{$k}['\"]\s*,\s*['\"]([^'\"]*)['\"]/", $src, $m) ? $m[1] : null;
    preg_match('/\$table_prefix\s*=\s*[\'"]([^\'"]*)/', $src, $p);

    return ['DB_HOST' => $get('DB_HOST'), 'DB_DATABASE' => $get('DB_NAME'), 'DB_USERNAME' => $get('DB_USER'), 'DB_PASSWORD' => $get('DB_PASSWORD'), 'prefix' => $p[1] ?? ''];
}

function connect(array $e): ?PDO
{
    if (empty($e['DB_DATABASE'])) {
        return null;
    }
    try {
        $host = $e['DB_HOST'] ?? 'localhost';
        $pdo = new PDO("mysql:host={$host};port=".($e['DB_PORT'] ?? 3306).";dbname={$e['DB_DATABASE']};charset=utf8mb4", $e['DB_USERNAME'] ?? '', $e['DB_PASSWORD'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('SET SESSION TRANSACTION READ ONLY');

        return $pdo;
    } catch (Throwable $t) {
        echo 'connect failed for '.$e['DB_DATABASE'].': '.get_class($t)."\n";

        return null;
    }
}

function profile(PDO $pdo): array
{
    $rows = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $n = (int) $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        $cols = $pdo->query("SHOW COLUMNS FROM `{$t}`")->fetchAll(PDO::FETCH_COLUMN);
        $latest = '';
        foreach (['updated_at', 'created_at', 'post_modified'] as $c) {
            if (in_array($c, $cols, true)) {
                $latest = (string) $pdo->query("SELECT MAX(`{$c}`) FROM `{$t}`")->fetchColumn();
                break;
            }
        }
        $rows[$t] = [$n, $latest];
    }

    return $rows;
}

$prodEnv = env_file($argv[1] ?? '');
if (! $prodEnv) {
    $prodEnv = wp_config($argv[3] ?? '');
}
$reviewEnv = env_file($argv[2] ?? '');

echo 'production database: '.($prodEnv['DB_DATABASE'] ?? 'unknown').(isset($prodEnv['prefix']) ? ' (wordpress prefix '.$prodEnv['prefix'].')' : '')."\n";
echo 'review database: '.($reviewEnv['DB_DATABASE'] ?? 'unknown')."\n";

$prod = ($p = connect($prodEnv)) ? profile($p) : [];
$rev = ($r = connect($reviewEnv)) ? profile($r) : [];

if ($p) {
    foreach (['migrations' => 'SELECT migration FROM migrations ORDER BY id DESC LIMIT 3'] as $t => $q) {
        try {
            echo "prod last migrations: ".implode(' | ', $p->query($q)->fetchAll(PDO::FETCH_COLUMN))."\n";
        } catch (Throwable $e) {
        }
    }
    try {
        echo 'prod users: '.$p->query('SELECT COUNT(*) FROM users')->fetchColumn().', active admins with is_owner: ';
        echo $p->query('SELECT COUNT(*) FROM users WHERE is_owner=1')->fetchColumn()."\n";
    } catch (Throwable $e) {
        echo "\n";
    }
}

printf("\n%-40s %10s %20s   %10s %20s\n", 'table', 'prod rows', 'prod latest', 'review', 'review latest');
foreach (array_unique(array_merge(array_keys($prod), array_keys($rev))) as $t) {
    [$pn, $pl] = $prod[$t] ?? ['-', ''];
    [$rn, $rl] = $rev[$t] ?? ['-', ''];
    printf("%-40s %10s %20s   %10s %20s%s\n", $t, $pn, substr($pl, 0, 19), $rn, substr($rl, 0, 19), $pn !== $rn ? '  *' : '');
}
