<?php

namespace Database\Seeders;

use App\Models\ReferenceRange;
use Illuminate\Database\Seeder;

// Normal ranges for adults, used only to flag readings for awareness.
// Run with: php artisan db:seed --class=ReferenceRangeSeeder
class ReferenceRangeSeeder extends Seeder
{
    public function run(): void
    {
        $ranges = [
            ['Blood sugar (fasting)', 'mg/dL', 70, 100],
            ['Systolic blood pressure', 'mmHg', 90, 120],
            ['Diastolic blood pressure', 'mmHg', 60, 80],
            ['Heart rate', 'bpm', 60, 100],
            ['Body temperature', 'C', 36.1, 37.5],
            ['Weight', 'kg', null, null],
        ];

        foreach ($ranges as [$type, $unit, $min, $max]) {
            ReferenceRange::updateOrCreate(
                ['type' => $type],
                ['unit' => $unit, 'min_value' => $min, 'max_value' => $max]
            );
        }
    }
}
