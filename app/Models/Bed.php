<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bed extends Model
{
    protected $fillable = ['code', 'ward_id', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function currentEncounter(): HasOne
    {
        return $this->hasOne(Encounter::class)->whereNull('discharged_at');
    }
}
