<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrugClass extends Model
{
    protected $fillable = ['name'];

    public function allergies(): HasMany
    {
        return $this->hasMany(Allergy::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }
}
