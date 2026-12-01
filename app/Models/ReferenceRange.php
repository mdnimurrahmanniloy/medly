<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferenceRange extends Model
{
    protected $fillable = ['type', 'unit', 'min_value', 'max_value'];

    protected $casts = [
        'min_value' => 'float',
        'max_value' => 'float',
    ];

    public function measurements(): HasMany
    {
        return $this->hasMany(Measurement::class);
    }

    // Compare a reading with this range: "low", "high", or "normal".
    public function classify(float $value): string
    {
        if ($this->min_value !== null && $value < $this->min_value) {
            return 'low';
        }

        if ($this->max_value !== null && $value > $this->max_value) {
            return 'high';
        }

        return 'normal';
    }

    // For example "70 to 100 mg/dL", or "no normal range" for weight.
    public function rangeText(): string
    {
        if ($this->min_value === null && $this->max_value === null) {
            return 'no normal range';
        }

        return $this->min_value . ' to ' . $this->max_value . ' ' . $this->unit;
    }
}
