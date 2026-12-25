<?php

namespace App\Models;

use App\Enums\JustificationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Justification extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'student_id',
        'date_from',
        'date_to',
        'reason',
        'file_path',
        'file_original_name',
        'file_mime',
        'file_size',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_comment',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'file_size' => 'integer',
            'status' => JustificationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function attendanceRecords(): BelongsToMany
    {
        return $this->belongsToMany(AttendanceRecord::class, 'justification_attendance_record');
    }
}
