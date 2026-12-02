<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingSession extends Model
{
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_SUBSTITUTED = 'substituted';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RESCHEDULED = 'rescheduled';

    public const STATUSES = [
        self::STATUS_COMPLETED,
        self::STATUS_SUBSTITUTED,
        self::STATUS_CANCELLED,
        self::STATUS_RESCHEDULED,
    ];

    protected $fillable = [
        'course_class_id',
        'tutor_id',
        'substitute_tutor_id',
        'rescheduled_to',
        'session_date',
        'status',
        'topic',
        'journal_notes',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'rescheduled_to' => 'date',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function substituteTutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_tutor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SessionNotification::class);
    }

    public function effectiveTutor(): ?User
    {
        if ($this->status === self::STATUS_SUBSTITUTED && $this->substituteTutor) {
            return $this->substituteTutor;
        }

        return $this->tutor;
    }

    public function isBillableForHonor(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_SUBSTITUTED], true);
    }

    public function statusLabel(): string
    {
        return __('app.session_status_' . ($this->status ?: self::STATUS_COMPLETED));
    }
}
