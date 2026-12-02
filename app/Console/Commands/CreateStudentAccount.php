<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateStudentAccount extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bimbel:create-student
        {--name= : Nama lengkap siswa}
        {--email= : Email login akun siswa}
        {--password= : Kata sandi akun (default: password)}
        {--phone= : Nomor HP/WhatsApp siswa (opsional)}
        {--student-id= : ID dari tabel students yang sudah ada (opsional)}';

    /**
     * The console command description.
     */
    protected $description = 'Generate 1 akun login Portal Siswa (beserta data siswa baru jika belum ada)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $studentIdOption = $this->option('student-id');
        $existingStudent = null;

        if ($studentIdOption) {
            $existingStudent = Student::find($studentIdOption);
            if (! $existingStudent) {
                $this->error("Data siswa dengan ID {$studentIdOption} tidak ditemukan.");

                return self::FAILURE;
            }
        }

        $name = $this->option('name')
            ?: ($existingStudent?->full_name ?? $this->ask('Nama lengkap siswa'));

        if (! $name) {
            $this->error('Nama siswa wajib diisi.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?: $this->ask('Email login siswa');

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("Email {$email} sudah terdaftar.");

            return self::FAILURE;
        }

        $password = $this->option('password') ?: 'password';
        $phone = $this->option('phone');

        [$student, $user] = DB::transaction(function () use ($existingStudent, $name, $email, $password, $phone) {
            $student = $existingStudent ?? Student::create([
                'student_number' => Student::generateStudentNumber(),
                'full_name' => $name,
                'phone' => $phone,
                'joined_at' => now()->toDateString(),
                'is_active' => true,
            ]);

            $user = User::create([
                'name' => $student->full_name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => User::ROLE_STUDENT,
                'locale' => 'id',
                'phone' => $phone ?? $student->phone,
                'student_id' => $student->id,
                'is_active' => true,
            ]);

            $student->update(['user_id' => $user->id]);

            return [$student, $user];
        });

        $this->info('Akun siswa berhasil dibuat:');
        $this->table(
            ['NIS', 'Nama Lengkap', 'Email Login', 'Kata Sandi', 'Role'],
            [[$student->student_number, $user->name, $user->email, $password, $user->role]]
        );

        return self::SUCCESS;
    }
}
