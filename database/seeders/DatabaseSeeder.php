<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Production records are never imported. The seeders below are additive and idempotent:
     * they add the permission catalogue and grant it to roles that already exist.
     */
    public function run(): void
    {
        $this->call([
            PermissionCatalogSeeder::class,
            RolePermissionGrantSeeder::class,
            FarmOwnerRoleSeeder::class,
        ]);
    }
}
