<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with development accounts.
     */
    public function run(): void
    {
        // These accounts have well-known passwords, so they must never exist in production.
        if (app()->isProduction()) {
            return;
        }

        $this->call([
            DemoCenterSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
