<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Models\Concerns\Archivable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use Archivable, HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'student_code',
        'birth_date',
        'phone',
        'guardian_name',
        'guardian_phone',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)
            ->where('status', EnrollmentStatus::Active->value)
            ->whereNull('ended_at');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function justifications(): HasMany
    {
        return $this->hasMany(Justification::class);
    }
}
