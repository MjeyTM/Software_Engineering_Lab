<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['code', 'name', 'type', 'price', 'active', 'version'];

    protected function casts(): array
    {
        return ['type' => ServiceType::class, 'active' => 'boolean', 'price' => 'integer'];
    }
}
