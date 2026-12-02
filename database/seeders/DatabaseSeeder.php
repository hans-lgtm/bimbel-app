<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\InstitutionSetting;
use App\Models\Program;
use App\Models\Student;
use App\Models\TeachingSession;
use App\Models\Tuition;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic demo data.
     */
    public function run(): void
    {
        // 0. Default Institution / Branding Settings
        InstitutionSetting::create([
            'institution_name' => config('bimbel.name', 'LBB Cendekia Nusantara'),
            'institution_tagline' => config('bimbel.tagline', 'Pusat Bimbingan Belajar & Kursus Terpadu'),
            'address' => config('bimbel.address'),
            'phone' => config('bimbel.phone'),
            'email' => config('bimbel.email'),
            'city' => config('bimbel.city'),
            'director_name' => config('bimbel.director_name'),
        ]);

        // 1. Users (Admin & Tutors)
        $admin = User::create([
            'name' => 'Admin Lembaga',
            'email' => 'admin@bimbel.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $tutorBudi = User::create([
            'name' => 'Budi Santoso, S.Pd.',
            'email' => 'budi@bimbel.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_TUTOR,
            'phone' => '081298765432',
            'specialty' => 'Matematika & Fisika',
            'honor_per_session' => 125000,
            'is_active' => true,
        ]);

        $tutorSiti = User::create([
            'name' => 'Siti Rahmawati, M.Pd.',
            'email' => 'siti@bimbel.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_TUTOR,
            'phone' => '081345678901',
            'specialty' => 'Bahasa Inggris & TOEFL',
            'honor_per_session' => 125000,
            'is_active' => true,
        ]);

        $tutorAndi = User::create([
            'name' => 'Andi Wijaya, S.Kom.',
            'email' => 'andi@bimbel.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_TUTOR,
            'phone' => '081567890123',
            'specialty' => 'Pemrograman Web',
            'honor_per_session' => 150000,
            'is_active' => true,
        ]);

        // 2. Programs
        $progMtk = Program::create([
            'code' => 'PRG-MTK',
            'name' => 'Intensif Matematika SMA & UTBK',
            'description' => 'Pendalaman materi matematika wajib & peminatan serta bedah soal SNBT/UTBK.',
            'monthly_fee' => 450000,
            'duration_months' => 6,
            'is_active' => true,
        ]);

        $progEng = Program::create([
            'code' => 'PRG-ENG',
            'name' => 'English Mastery & TOEFL Prep',
            'description' => 'Program peningkatan speaking, grammar, dan persiapan skor TOEFL ITP > 550.',
            'monthly_fee' => 400000,
            'duration_months' => 4,
            'is_active' => true,
        ]);

        $progWeb = Program::create([
            'code' => 'PRG-WEB',
            'name' => 'Fullstack Web Development',
            'description' => 'Belajar HTML, Tailwind CSS, PHP, Laravel, dan MySQL hingga siap kerja.',
            'monthly_fee' => 650000,
            'duration_months' => 6,
            'is_active' => true,
        ]);

        $progIpa = Program::create([
            'code' => 'PRG-IPA',
            'name' => 'Bimbingan Terpadu IPA SMP',
            'description' => 'Pendampingan PR, ulangan harian, dan persiapan ujian sekolah untuk kelas 7-9.',
            'monthly_fee' => 325000,
            'duration_months' => 12,
            'is_active' => true,
        ]);

        // Include today's day name so dashboard "Jadwal Hari Ini" is always lively
        $daysMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $todayName = $daysMap[now()->dayOfWeekIso];

        // 3. Course Classes
        $classMtk = CourseClass::create([
            'program_id' => $progMtk->id,
            'tutor_id' => $tutorBudi->id,
            'name' => 'Matematika SMA - Batch A',
            'schedule_days' => "{$todayName}, Rabu, Jumat",
            'start_time' => '15:30',
            'end_time' => '17:00',
            'room' => 'Ruang 101',
            'capacity' => 15,
            'is_active' => true,
        ]);

        $classEng = CourseClass::create([
            'program_id' => $progEng->id,
            'tutor_id' => $tutorSiti->id,
            'name' => 'TOEFL Preparation - Sore',
            'schedule_days' => "{$todayName}, Kamis",
            'start_time' => '16:00',
            'end_time' => '17:30',
            'room' => 'Ruang 102',
            'capacity' => 12,
            'is_active' => true,
        ]);

        $classWeb = CourseClass::create([
            'program_id' => $progWeb->id,
            'tutor_id' => $tutorAndi->id,
            'name' => 'Laravel Bootcamp - Weekend',
            'schedule_days' => 'Sabtu, Minggu',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'room' => 'Lab Komputer 1',
            'capacity' => 10,
            'is_active' => true,
        ]);

        $classIpa = CourseClass::create([
            'program_id' => $progIpa->id,
            'tutor_id' => $tutorBudi->id,
            'name' => 'IPA Terpadu SMP - Reguler',
            'schedule_days' => 'Selasa, Kamis',
            'start_time' => '14:00',
            'end_time' => '15:30',
            'room' => 'Ruang 103',
            'capacity' => 15,
            'is_active' => true,
        ]);

        // 4. Students
        $studentRows = [
            ['Ahmad Fauzan', 'male', '2009-04-12', '081211110001', 'Hendra Pratama', '081222220001', 'Jl. Melati No. 12, Jakarta Selatan'],
            ['Nadia Putri Lestari', 'female', '2009-08-23', '081211110002', 'Ratna Sari', '081222220002', 'Jl. Anggrek No. 5, Depok'],
            ['Rizky Ramadhan', 'male', '2008-11-05', '081211110003', 'Agus Salim', '081222220003', 'Jl. Kenanga No. 18, Jakarta Selatan'],
            ['Clarissa Wijaya', 'female', '2008-02-19', '081211110004', 'Bambang Wijaya', '081222220004', 'Jl. Kemang Timur No. 88, Jakarta Selatan'],
            ['Dimas Prasetyo', 'male', '2010-06-30', '081211110005', 'Yuni Astuti', '081222220005', 'Jl. Cilandak KKO No. 21, Jakarta Selatan'],
            ['Aulia Zahra', 'female', '2009-01-14', '081211110006', 'Ridwan Kamiludin', '081222220006', 'Jl. Fatmawati No. 34, Jakarta Selatan'],
            ['Bagas Saputra', 'male', '2007-09-08', '081211110007', 'Dedi Saputra', '081222220007', 'Jl. Cipete Raya No. 7, Jakarta Selatan'],
            ['Salsabila Nur', 'female', '2011-03-25', '081211110008', 'Nurhayati', '081222220008', 'Jl. Pasar Minggu No. 40, Jakarta Selatan'],
        ];

        $students = [];
        foreach ($studentRows as $index => $row) {
            $students[] = Student::create([
                'student_number' => 'SIS-' . now()->format('Y') . '-' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'full_name' => $row[0],
                'gender' => $row[1],
                'birth_date' => $row[2],
                'phone' => $row[3],
                'parent_name' => $row[4],
                'parent_phone' => $row[5],
                'address' => $row[6],
                'joined_at' => now()->subMonths(2)->toDateString(),
                'is_active' => true,
            ]);
        }

        // Enroll students to classes
        $classMtk->students()->attach([$students[0]->id, $students[1]->id, $students[2]->id, $students[5]->id], ['enrolled_at' => now()->subMonth()->toDateString(), 'status' => 'active']);
        $classEng->students()->attach([$students[1]->id, $students[3]->id, $students[5]->id, $students[6]->id], ['enrolled_at' => now()->subMonth()->toDateString(), 'status' => 'active']);
        $classWeb->students()->attach([$students[2]->id, $students[6]->id], ['enrolled_at' => now()->subMonth()->toDateString(), 'status' => 'active']);
        $classIpa->students()->attach([$students[4]->id, $students[7]->id], ['enrolled_at' => now()->subMonth()->toDateString(), 'status' => 'active']);

        // Demo Student Portal accounts linked to seeded students
        foreach ($students as $index => $student) {
            if ($index === 0) {
                $student->provisionLoginAccount('siswa@bimbel.test', 'password');
            } else {
                $student->provisionLoginAccount();
            }
        }

        // 5. Teaching Sessions & Attendances
        $session1 = TeachingSession::create([
            'course_class_id' => $classMtk->id,
            'tutor_id' => $tutorBudi->id,
            'session_date' => now()->subDays(2)->toDateString(),
            'status' => TeachingSession::STATUS_COMPLETED,
            'topic' => 'Persamaan Kuadrat & Fungsi Kuadrat',
            'journal_notes' => 'Siswa mengerjakan 15 soal latihan UTBK dengan baik. PR halaman 42.',
        ]);

        $statuses1 = ['present', 'present', 'excused', 'present'];
        foreach ([$students[0], $students[1], $students[2], $students[5]] as $idx => $student) {
            Attendance::create([
                'teaching_session_id' => $session1->id,
                'student_id' => $student->id,
                'status' => $statuses1[$idx],
                'notes' => $statuses1[$idx] === 'excused' ? 'Izin acara keluarga' : null,
            ]);
        }

        $session2 = TeachingSession::create([
            'course_class_id' => $classEng->id,
            'tutor_id' => $tutorSiti->id,
            'substitute_tutor_id' => $tutorAndi->id,
            'session_date' => now()->subDay()->toDateString(),
            'status' => TeachingSession::STATUS_SUBSTITUTED,
            'topic' => 'TOEFL Structure: Subject-Verb Agreement',
            'journal_notes' => 'Siti berhalangan hadir, digantikan oleh Andi. Simulasi mini-test berjalan lancar.',
        ]);

        $statuses2 = ['present', 'sick', 'present', 'present'];
        foreach ([$students[1], $students[3], $students[5], $students[6]] as $idx => $student) {
            Attendance::create([
                'teaching_session_id' => $session2->id,
                'student_id' => $student->id,
                'status' => $statuses2[$idx],
                'notes' => $statuses2[$idx] === 'sick' ? 'Demam' : null,
            ]);
        }

        TeachingSession::create([
            'course_class_id' => $classIpa->id,
            'tutor_id' => $tutorBudi->id,
            'session_date' => now()->subDays(3)->toDateString(),
            'status' => TeachingSession::STATUS_CANCELLED,
            'topic' => 'Tutor sakit mendadak — kelas diliburkan',
            'journal_notes' => 'Tidak ada tutor pengganti, akan diganti minggu depan.',
        ]);

        // 6. Tuition (SPP) Records for current month
        $month = now()->month;
        $year = now()->year;
        $seq = 1;

        $tuitionSeeds = [
            [$students[0], $progMtk, 'paid', 'transfer', now()->subDays(5)->toDateString()],
            [$students[1], $progMtk, 'paid', 'qris', now()->subDays(3)->toDateString()],
            [$students[1], $progEng, 'unpaid', null, null],
            [$students[2], $progMtk, 'paid', 'cash', now()->subDays(1)->toDateString()],
            [$students[2], $progWeb, 'unpaid', null, null],
            [$students[3], $progEng, 'unpaid', null, null],
            [$students[4], $progIpa, 'paid', 'transfer', now()->subDays(4)->toDateString()],
            [$students[5], $progMtk, 'unpaid', null, null],
            [$students[6], $progWeb, 'paid', 'transfer', now()->subDays(2)->toDateString()],
            [$students[7], $progIpa, 'unpaid', null, null],
        ];

        foreach ($tuitionSeeds as [$student, $program, $status, $method, $paidAt]) {
            $ym = $year . str_pad((string) $month, 2, '0', STR_PAD_LEFT);
            Tuition::create([
                'invoice_number' => "INV-{$ym}-" . str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                'student_id' => $student->id,
                'program_id' => $program->id,
                'billing_month' => $month,
                'billing_year' => $year,
                'amount' => $program->monthly_fee,
                'due_date' => now()->subDays(2)->toDateString(),
                'status' => $status,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'recorded_by' => $status === 'paid' ? $admin->id : null,
            ]);
        }

        // 7. Sample Graduation Certificates
        Certificate::create([
            'certificate_number' => 'SERT/' . $year . '/' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '/0001',
            'student_id' => $students[3]->id,
            'program_id' => $progEng->id,
            'issued_date' => now()->subDays(7)->toDateString(),
            'predicate' => 'Sangat Baik',
            'notes' => 'Skor Tryout Akhir TOEFL: 585',
        ]);

        Certificate::create([
            'certificate_number' => 'SERT/' . $year . '/' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '/0002',
            'student_id' => $students[6]->id,
            'program_id' => $progWeb->id,
            'issued_date' => now()->subDays(3)->toDateString(),
            'predicate' => 'Cum Laude',
            'notes' => 'Menyelesaikan proyek akhir aplikasi Laravel dengan predikat terbaik.',
        ]);

        // Mark all seeded records so DEMO_MODE cleanup preserves baseline data
        foreach ([
            User::class,
            Program::class,
            CourseClass::class,
            Student::class,
            TeachingSession::class,
            Tuition::class,
            Certificate::class,
        ] as $modelClass) {
            $modelClass::query()->update(['is_seeded' => true]);
        }
    }
}
