<?php

namespace App\Models;

use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use Archivable, HasFactory, HasUuids;

    protected $fillable = [
        'code',
        'name',
        'level',
        'duration_years',
        'description',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_years' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
