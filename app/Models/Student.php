<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_number',
        'full_name',
        'birth_date',
        'gender',
        'address',
        'photo_path',
        'phone',
        'parent_name',
        'parent_phone',
        'joined_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function courseClasses(): BelongsToMany
    {
        return $this->belongsToMany(CourseClass::class, 'class_student')
            ->withPivot(['enrolled_at', 'status'])
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function tuitions(): HasMany
    {
        return $this->hasMany(Tuition::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function sessionNotifications(): HasMany
    {
        return $this->hasMany(SessionNotification::class)->orderByDesc('created_at');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasExternalEmail(): bool
    {
        $email = $this->user?->email;
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $internalDomain = '@' . config('bimbel.student_email_domain', 'student.local');

        return ! str_ends_with(strtolower($email), strtolower($internalDomain))
            && ! str_ends_with(strtolower($email), '.local');
    }

    /**
     * Generate a unique internal student login email based on NIS/name slug and configured domain.
     */
    public static function generateUniqueLoginEmail(string $studentNumber, ?string $fullName = null): string
    {
        $domain = config('bimbel.student_email_domain', 'student.local');
        $base = Str::slug($studentNumber) ?: Str::slug((string) $fullName) ?: 'student';
        $candidate = "{$base}@{$domain}";
        $suffix = 2;

        while (User::where('email', $candidate)->exists()) {
            $candidate = "{$base}-{$suffix}@{$domain}";
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Provision a linked student portal User account (default password = student_number).
     */
    public function provisionLoginAccount(?string $email = null, ?string $plainPassword = null): User
    {
        $loginEmail = $email ?: self::generateUniqueLoginEmail($this->student_number, $this->full_name);
        $password = $plainPassword ?: $this->student_number;

        $user = User::create([
            'name' => $this->full_name,
            'email' => $loginEmail,
            'password' => Hash::make($password),
            'role' => User::ROLE_STUDENT,
            'locale' => 'id',
            'phone' => $this->phone,
            'student_id' => $this->id,
            'is_active' => $this->is_active,
        ]);

        $this->update(['user_id' => $user->id]);

        return $user;
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path || ! Storage::disk('public')->exists($this->photo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    /**
     * Calculate attendance percentage (present out of total recorded sessions).
     */
    public function attendancePercentage(): ?float
    {
        $total = $this->relationLoaded('attendances')
            ? $this->attendances->count()
            : $this->attendances()->count();

        if ($total === 0) {
            return null;
        }

        $present = $this->relationLoaded('attendances')
            ? $this->attendances->where('status', Attendance::STATUS_PRESENT)->count()
            : $this->attendances()->where('status', Attendance::STATUS_PRESENT)->count();

        return round(($present / $total) * 100, 1);
    }

    public function genderLabel(): string
    {
        return match ($this->gender) {
            'male' => 'Laki-laki',
            'female' => 'Perempuan',
            default => '-',
        };
    }

    /**
     * Generate a unique sequential Student ID (NIS), e.g., SIS-2026-0001.
     */
    public static function generateStudentNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "SIS-{$year}-";
        $latest = static::where('student_number', 'like', "{$prefix}%")
            ->orderByDesc('student_number')
            ->value('student_number');

        $nextNumber = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
