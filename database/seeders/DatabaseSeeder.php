<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RealEstateSeeder::class,
            VerifiedTourShowcaseSeeder::class,
            DemoClientActivitySeeder::class,
        ]);
    }
}
