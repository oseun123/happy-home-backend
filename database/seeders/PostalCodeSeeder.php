<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class PostalCodeSeeder extends Seeder
{
    /**
     * Seed the postal_codes table from database/data/nigerian-postcodes.csv.
     *
     * The CSV is intentionally not committed: download the public dataset
     * first with `php artisan postal-codes:import --download`, or drop your
     * own file at the path below.
     */
    public function run()
    {
        $path = database_path('data/nigerian-postcodes.csv');

        if (!is_file($path)) {
            if ($this->command) {
                $this->command->warn(
                    'No dataset found at database/data/nigerian-postcodes.csv.'
                );
                $this->command->line(
                    'Run: php artisan postal-codes:import --download'
                );
            }

            return;
        }

        Artisan::call('postal-codes:import', [
            'file' => $path,
            '--source' => 'supermx1',
        ]);

        if ($this->command) {
            $this->command->info(Artisan::output());
        }
    }
}
