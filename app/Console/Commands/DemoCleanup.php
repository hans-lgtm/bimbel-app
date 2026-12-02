<?php

namespace App\Console\Commands;

use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\Program;
use App\Models\Student;
use App\Models\TeachingSession;
use App\Models\Tuition;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class DemoCleanup extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'demo:cleanup
        {--force : Hapus semua record non-seeded tanpa menunggu batas DEMO_TTL_MINUTES}';

    /**
     * The console command description.
     */
    protected $description = 'Bersihkan record non-seeded yang kedaluwarsa saat DEMO_MODE aktif';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $ttlMinutes = max(1, (int) config('app.demo_ttl_minutes', 30));
        $cutoff = now()->subMinutes($ttlMinutes);
        $force = (bool) $this->option('force');

        $scope = fn ($query) => $query
            ->where('is_seeded', false)
            ->when(! $force, fn ($q) => $q->where('created_at', '<=', $cutoff));

        $deleted = [];

        $deleted['certificates'] = $scope(Certificate::query())->delete();
        $deleted['tuitions'] = $scope(Tuition::query())->delete();
        $deleted['teaching_sessions'] = $scope(TeachingSession::query())->delete();

        // Delete non-seeded students and clean up any uploaded photos
        $expiredStudents = $scope(Student::query())->get();
        foreach ($expiredStudents as $student) {
            if ($student->photo_path) {
                Storage::disk('public')->delete($student->photo_path);
            }
            $student->delete();
        }
        $deleted['students'] = $expiredStudents->count();

        $deleted['course_classes'] = $scope(CourseClass::query())->delete();
        $deleted['programs'] = $scope(Program::query())->delete();
        $deleted['users'] = $scope(User::query())->delete();

        $total = array_sum($deleted);
        $this->info("Demo cleanup selesai. Total record dihapus: {$total}.");

        return self::SUCCESS;
    }
}
