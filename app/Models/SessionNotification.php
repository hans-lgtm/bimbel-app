<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionNotification extends Model
{
    use HasFactory;

    public const TYPE_CANCELLED = 'cancelled';

    protected $fillable = [
        'teaching_session_id',
        'student_id',
        'type',
        'title',
        'message',
        'email_sent',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'email_sent' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function teachingSession(): BelongsTo
    {
        return $this->belongsTo(TeachingSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }
}
