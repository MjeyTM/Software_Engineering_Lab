<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ward extends Model
{
    protected $fillable = ['code', 'name'];

    public function encounters(): HasMany
    {
        return $this->hasMany(Encounter::class);
    }

    public function beds(): HasMany
    {
        return $this->hasMany(Bed::class);
    }
}
