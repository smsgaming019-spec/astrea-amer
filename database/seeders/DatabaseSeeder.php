<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * No user accounts are seeded. Create the Super Admin with: php artisan astrea:create-super-admin
     */
    public function run(): void
    {
        $this->call([PermissionSeeder::class, CatalogueSeeder::class, ThemeSeeder::class]);
    }
}
