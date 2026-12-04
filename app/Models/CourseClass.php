<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'tutor_id',
        'name',
        'schedule_days',
        'start_time',
        'end_time',
        'room',
        'capacity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'class_student')
            ->withPivot(['enrolled_at', 'status'])
            ->withTimestamps();
    }

    public function teachingSessions(): HasMany
    {
        return $this->hasMany(TeachingSession::class);
    }

    public function scheduleTimeRange(): string
    {
        return substr((string) $this->start_time, 0, 5) . ' - ' . substr((string) $this->end_time, 0, 5);
    }

    public function localizedScheduleDays(): string
    {
        return static::localizeDays($this->schedule_days);
    }

    public static function localizeDays(?string $days): string
    {
        if (! $days) {
            return '';
        }

        if (app()->getLocale() === 'id') {
            return $days;
        }

        $map = [
            'Senin' => __('app.day_senin'),
            'Selasa' => __('app.day_selasa'),
            'Rabu' => __('app.day_rabu'),
            'Kamis' => __('app.day_kamis'),
            'Jumat' => __('app.day_jumat'),
            'Sabtu' => __('app.day_sabtu'),
            'Minggu' => __('app.day_minggu'),
        ];

        return str_ireplace(array_keys($map), array_values($map), $days);
    }
}
