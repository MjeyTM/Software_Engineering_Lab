<?php

namespace App\Models;

use App\Enums\EncounterType;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Encounter extends Model
{
    protected $fillable = [
        'patient_id', 'ward_id', 'bed_id', 'doctor_id', 'admitted_by',
        'type', 'admitted_at', 'discharged_by', 'discharged_at', 'summary', 'assignment_version',
    ];

    protected function casts(): array
    {
        return [
            'type' => EncounterType::class,
            'admitted_at' => 'datetime',
            'discharged_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(MedicalOrder::class);
    }

    public function isOpen(): bool
    {
        return $this->discharged_at === null;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('discharged_at');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Reception, Role::Finance => $query,
            Role::Doctor => $query->where('doctor_id', $user->id),
            Role::Nurse => $query->where('ward_id', $user->ward_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
