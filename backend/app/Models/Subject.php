<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use Archivable, HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'default_hours_per_week',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'default_hours_per_week' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}
