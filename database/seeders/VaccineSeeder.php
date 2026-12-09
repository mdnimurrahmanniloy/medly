<?php

namespace Database\Seeders;

use App\Models\Vaccine;
use Illuminate\Database\Seeder;

// A SAMPLE of the childhood schedule, for awareness only.
// Check it against the official national (EPI) schedule before relying on it.
// Run with: php artisan db:seed --class=VaccineSeeder
class VaccineSeeder extends Seeder
{
    public function run(): void
    {
        $vaccines = [
            ['BCG', 0, 'Tuberculosis, at birth'],
            ['Pentavalent (dose 1)', 6, '6 weeks'],
            ['Pentavalent (dose 2)', 10, '10 weeks'],
            ['Pentavalent (dose 3)', 14, '14 weeks'],
            ['OPV (dose 1)', 6, 'Oral polio, 6 weeks'],
            ['OPV (dose 2)', 10, '10 weeks'],
            ['OPV (dose 3)', 14, '14 weeks'],
            ['PCV (dose 1)', 6, 'Pneumococcal, 6 weeks'],
            ['PCV (dose 2)', 10, '10 weeks'],
            ['PCV (dose 3)', 14, '14 weeks'],
            ['IPV', 14, 'Injected polio, 14 weeks'],
            ['MR (dose 1)', 39, 'Measles and rubella, 9 months'],
            ['MR (dose 2)', 65, '15 months'],
        ];

        foreach ($vaccines as [$name, $weeks, $note]) {
            Vaccine::updateOrCreate(['name' => $name], ['due_age_weeks' => $weeks, 'note' => $note]);
        }
    }
}
