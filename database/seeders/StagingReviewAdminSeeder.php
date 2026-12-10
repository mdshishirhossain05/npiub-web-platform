<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StagingReviewAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) getenv('STAGING_ADMIN_PASSWORD');

        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== '/var/www/html/database/staging.sqlite'
            || (getenv('STAGING_CONTENT_MODE') ?: 'demo') !== 'demo'
            || strlen($password) < 24
            || User::query()->exists()) {
            throw new \RuntimeException('Review admin is restricted to a fresh isolated demo database.');
        }

        DB::transaction(function () use ($password): void {
            $user = User::create([
                'name' => 'Staging Review Administrator',
                'email' => 'review-admin@example.test',
                'password' => $password,
                'is_active' => true,
            ]);
            $user->assignRole('super_admin');
        });
    }
}
