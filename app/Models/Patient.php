<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends Model
{
    protected $fillable = ['first_name', 'last_name', 'name_key', 'national_id', 'birth_date', 'phone', 'allergies', 'allergy_version'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function recordNumber(): string
    {
        return sprintf('HIS-%06d', $this->id);
    }

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function currentEncounter(): HasOne
    {
        return $this->hasOne(Encounter::class)->whereNull('discharged_at');
    }
}
