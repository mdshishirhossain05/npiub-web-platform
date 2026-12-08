<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ReviewDatabaseCompatibility extends Command
{
    protected $signature = 'npiub:database-review';

    protected $description = 'Read-only schema, migration and public-content count report; never prints row data';

    public function handle(): int
    {
        if (! Schema::hasTable('migrations')) {
            $this->error('Migration ledger missing.');

            return self::FAILURE;
        }
        $recorded = DB::table('migrations')->pluck('migration')->all();
        $expected = array_map(fn ($path) => basename($path, '.php'), glob(database_path('migrations/*.php')) ?: []);
        $pending = array_values(array_diff($expected, $recorded));
        $unknown = array_values(array_diff($recorded, $expected));
        $this->line('Recorded: '.count($recorded).'; expected: '.count($expected).'; pending: '.count($pending).'; unknown: '.count($unknown));
        foreach ($pending as $name) {
            $this->line('Pending: '.$name);
        }
        $rows = [];
        $missing = false;
        foreach ([
            'pages' => ['id', 'slug', 'is_published'],
            'people' => ['id', 'slug', 'is_active'],
            'menu_items' => ['id', 'menu_id', 'parent_id', 'is_active'],
            'programs' => ['id', 'entry_routes'],
            'departments' => ['id', 'fee_intake'],
            'notices' => ['id', 'pin_until'],
            'media' => ['id', 'uuid', 'disk', 'file_name', 'size', 'custom_properties'],
            'faculties' => ['id'],
            'gallery_albums' => ['id'],
            'gallery_images' => ['id'],
            'alumni' => ['id'],
            'news' => ['id'],
            'events' => ['id'],
            'research' => ['id'],
        ] as $table => $columns) {
            $exists = Schema::hasTable($table);
            $absent = $exists ? array_values(array_diff($columns, Schema::getColumnListing($table))) : $columns;
            $missing = $missing || ! $exists || $absent !== [];
            $rows[] = [$table, $exists ? DB::table($table)->count() : 'missing', implode(', ', $absent)];
        }
        $this->table(['Table', 'Rows', 'Missing columns'], $rows);
        $this->info('Read-only: no migrations, imports, seeds or updates executed.');

        return $pending === [] && $unknown === [] && ! $missing ? self::SUCCESS : self::FAILURE;
    }
}
