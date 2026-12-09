<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Allergy extends Model
{
    protected $fillable = ['family_member_id', 'name', 'drug_class_id'];

    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    public function drugClass(): BelongsTo
    {
        return $this->belongsTo(DrugClass::class);
    }
}
