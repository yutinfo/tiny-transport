<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Reference data is safe everywhere.
        $this->call(LocationSeeder::class);

        // Demo accounts use well-known passwords ("password"). Never create
        // them outside local/testing — on a real server use
        // `php artisan user:create-admin` instead.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Skipping demo users, drivers and sample data outside local/testing. Create an admin with: php artisan user:create-admin');

            return;
        }

        $this->call([
            UserSeeder::class,
            DriverSeeder::class,
            SampleDataSeeder::class,
        ]);

    }
}
