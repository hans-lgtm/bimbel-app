<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    public const STATUS_PRESENT = 'present';
    public const STATUS_EXCUSED = 'excused';
    public const STATUS_SICK = 'sick';
    public const STATUS_ABSENT = 'absent';

    public const STATUS_LABELS = [
        self::STATUS_PRESENT => 'Hadir',
        self::STATUS_EXCUSED => 'Izin',
        self::STATUS_SICK => 'Sakit',
        self::STATUS_ABSENT => 'Alpha',
    ];

    protected $fillable = [
        'teaching_session_id',
        'student_id',
        'status',
        'notes',
    ];

    public function teachingSession(): BelongsTo
    {
        return $this->belongsTo(TeachingSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PRESENT => __('app.attendance_status_present'),
            self::STATUS_EXCUSED => __('app.attendance_status_excused'),
            self::STATUS_SICK => __('app.attendance_status_sick'),
            self::STATUS_ABSENT => __('app.attendance_status_absent'),
        ];
    }

    public function statusLabel(): string
    {
        return static::statusLabels()[$this->status] ?? ucfirst($this->status);
    }
}
