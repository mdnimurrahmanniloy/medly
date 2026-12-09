<?php

namespace Database\Seeders;

use App\Models\DrugClass;
use Illuminate\Database\Seeder;

// Common medicine groups, used to warn about allergies for awareness only.
// Run with: php artisan db:seed --class=DrugClassSeeder
class DrugClassSeeder extends Seeder
{
    public function run(): void
    {
        $classes = [
            'Penicillins', 'Cephalosporins', 'Macrolides', 'Fluoroquinolones', 'Tetracyclines',
            'Sulfonamides', 'NSAIDs (for example ibuprofen)', 'Opioids', 'Statins',
            'ACE inhibitors', 'Beta blockers', 'Benzodiazepines',
        ];

        foreach ($classes as $name) {
            DrugClass::firstOrCreate(['name' => $name]);
        }
    }
}
