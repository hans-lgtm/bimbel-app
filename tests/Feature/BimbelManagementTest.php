<?php

namespace Tests\Feature;

use App\Mail\SessionCancelledMail;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CourseClass;
use App\Models\InstitutionSetting;
use App\Models\Program;
use App\Models\SessionNotification;
use App\Models\Student;
use App\Models\TeachingSession;
use App\Models\Tuition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BimbelManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.demo_mode' => false]);
    }

    public function test_seeded_admin_and_tutor_can_login_and_role_access_is_enforced(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $tutor = User::where('email', 'budi@bimbel.test')->firstOrFail();

        // Admin can access dashboard, programs, and tuitions
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/programs')->assertOk();
        $this->actingAs($admin)->get('/tuitions')->assertOk();

        // Tutor can access dashboard, classes, and attendances, but not admin-only routes
        $this->actingAs($tutor)->get('/dashboard')->assertOk();
        $this->actingAs($tutor)->get('/classes')->assertOk();
        $this->actingAs($tutor)->get('/attendances')->assertOk();
        $this->actingAs($tutor)->get('/programs')->assertForbidden();
        $this->actingAs($tutor)->get('/tuitions')->assertForbidden();
    }

    public function test_attendance_prevents_duplicate_entries_for_same_session_and_student(): void
    {
        $this->seed();

        $tutor = User::where('email', 'budi@bimbel.test')->firstOrFail();
        $class = CourseClass::where('tutor_id', $tutor->id)->with('students')->firstOrFail();
        $student = $class->students->firstOrFail();
        $date = now()->toDateString();

        // First submission
        $this->actingAs($tutor)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $date,
            'status' => 'completed',
            'topic' => 'Aljabar Linear',
            'journal_notes' => 'Pertemuan 1',
            'attendances' => [
                $student->id => ['status' => 'present', 'notes' => 'Tepat waktu'],
            ],
        ])->assertRedirect();

        // Second submission for the same class & date updates instead of duplicating
        $this->actingAs($tutor)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $date,
            'status' => 'completed',
            'topic' => 'Aljabar Linear (Revisi)',
            'journal_notes' => 'Pertemuan 1 Revisi',
            'attendances' => [
                $student->id => ['status' => 'excused', 'notes' => 'Izin pulang awal'],
            ],
        ])->assertRedirect();

        $this->assertEquals(1, TeachingSession::where('course_class_id', $class->id)->whereDate('session_date', $date)->count());
        $session = TeachingSession::where('course_class_id', $class->id)->whereDate('session_date', $date)->firstOrFail();

        $this->assertEquals(1, Attendance::where('teaching_session_id', $session->id)->where('student_id', $student->id)->count());
        $this->assertDatabaseHas('attendances', [
            'teaching_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'excused',
        ]);
    }

    public function test_printable_documents_render_successfully(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $student = Student::firstOrFail();
        $paidTuition = Tuition::where('status', 'paid')->firstOrFail();
        $certificate = Certificate::firstOrFail();

        $this->actingAs($admin)->get(route('students.id-card', $student))
            ->assertOk()
            ->assertSee($student->student_number);

        $this->actingAs($admin)->get(route('tuitions.receipt', $paidTuition))
            ->assertOk()
            ->assertSee($paidTuition->invoice_number);

        $this->actingAs($admin)->get(route('certificates.print', $certificate))
            ->assertOk()
            ->assertSee($certificate->certificate_number);
    }

    public function test_tutor_recap_student_portal_and_csv_import_export_work(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $studentUser = User::where('email', 'siswa@bimbel.test')->firstOrFail();

        // Student portal access & RBAC
        $this->actingAs($studentUser)->get('/dashboard')->assertOk()->assertSee('Portal Siswa');
        $this->actingAs($studentUser)->get('/classes')->assertForbidden();
        $this->actingAs($studentUser)->get('/tuitions')->assertForbidden();

        // Tutor honor recap
        $this->actingAs($admin)->get(route('tutors.recap'))
            ->assertOk()
            ->assertSee('Budi Santoso, S.Pd.');

        // CSV exports & template
        $this->actingAs($admin)->get(route('students.export'))->assertOk();
        $this->actingAs($admin)->get(route('students.template'))->assertOk();
        $this->actingAs($admin)->get(route('tuitions.export'))->assertOk();

        // CSV import
        $csvContent = "full_name,gender,birth_date,phone,parent_name,parent_phone,address\n"
            . "Siswa Impor Satu,male,2010-01-15,081299990001,Orang Tua Satu,081299990002,Jl. Mawar 1\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $csvContent);

        $this->actingAs($admin)->post(route('students.import'), ['csv_file' => $file])
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', ['full_name' => 'Siswa Impor Satu']);
    }

    public function test_student_photo_upload_id_card_modes_and_locale_switcher(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();

        // 1. Upload student photo on create
        $photo = UploadedFile::fake()->image('avatar.jpg', 300, 400);
        $this->actingAs($admin)->post(route('students.store'), [
            'full_name' => 'Siswa Foto Baru',
            'photo' => $photo,
            'is_active' => '1',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('full_name', 'Siswa Foto Baru')->firstOrFail();
        $this->assertNotNull($student->photo_path);
        Storage::disk('public')->assertExists($student->photo_path);

        // 2. ID Card shows uploaded photo by default, and blank 3x4 box when ?blank_photo=1
        $this->actingAs($admin)->get(route('students.id-card', $student))
            ->assertOk()
            ->assertSee($student->photoUrl());

        $this->actingAs($admin)->get(route('students.id-card', [$student, 'blank_photo' => 1]))
            ->assertOk()
            ->assertSee('Tempel Foto 3x4');

        // 3. Language switcher (ID -> EN -> ID)
        $this->actingAs($admin)->get(route('locale.switch', 'en'))->assertRedirect();
        $this->assertEquals('en', $admin->fresh()->locale);
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Operational Overview');

        $this->actingAs($admin)->get(route('locale.switch', 'id'))->assertRedirect();
        $this->assertEquals('id', $admin->fresh()->locale);
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan Operasional');
    }

    public function test_admin_can_update_institution_branding_and_logo(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $logo = UploadedFile::fake()->image('brand-logo.png', 200, 200);

        $this->actingAs($admin)->put(route('settings.institution.update'), [
            'institution_name' => 'Akademi Bintang Cerdas',
            'institution_tagline' => 'Kursus Modern & Terpercaya',
            'logo' => $logo,
        ])->assertRedirect(route('settings.institution.edit'));

        $setting = InstitutionSetting::current();
        $this->assertEquals('Akademi Bintang Cerdas', $setting->institution_name);
        $this->assertNotNull($setting->logo_path);
        Storage::disk('public')->assertExists($setting->logo_path);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Akademi Bintang Cerdas')
            ->assertSee($setting->logoUrl());

        // Remove custom logo and fall back to monogram
        $this->actingAs($admin)->put(route('settings.institution.update'), [
            'institution_name' => 'Akademi Bintang Cerdas',
            'institution_tagline' => 'Kursus Modern & Terpercaya',
            'remove_logo' => '1',
        ])->assertRedirect(route('settings.institution.edit'));

        $this->assertNull(InstitutionSetting::current()->logo_path);
    }

    public function test_admin_can_upload_and_remove_custom_certificate_background(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $certificate = Certificate::firstOrFail();
        $bgImage = UploadedFile::fake()->image('cert-bg.png', 1754, 1240);

        $this->actingAs($admin)->get(route('certificates.design'))
            ->assertOk()
            ->assertSee('297 × 210 mm');

        $this->actingAs($admin)->put(route('certificates.design.update'), [
            'certificate_bg' => $bgImage,
            'certificate_text_color' => '#1E293B',
            'certificate_name_size' => 38,
            'certificate_top_offset' => 80,
            'certificate_show_predicate' => '1',
        ])->assertRedirect(route('certificates.design'));

        $setting = InstitutionSetting::current();
        $this->assertNotNull($setting->certificate_bg_path);
        Storage::disk('public')->assertExists($setting->certificate_bg_path);

        $this->actingAs($admin)->get(route('certificates.print', $certificate))
            ->assertOk()
            ->assertSee($setting->certificateBgUrl())
            ->assertSee('padding-top: 80px; color: #1E293B;')
            ->assertSee('font-size: 38px;')
            ->assertSee($certificate->predicate);

        // Remove custom background & hide predicate
        $this->actingAs($admin)->put(route('certificates.design.update'), [
            'remove_certificate_bg' => '1',
        ])->assertRedirect(route('certificates.design'));

        $this->assertNull(InstitutionSetting::current()->certificate_bg_path);
        $this->assertFalse(InstitutionSetting::current()->certificate_show_predicate);
        $this->actingAs($admin)->get(route('certificates.print', $certificate))
            ->assertOk()
            ->assertDontSee($certificate->predicate);
    }

    public function test_first_login_onboarding_guide_and_reopen_button(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $tutor = User::where('email', 'budi@bimbel.test')->firstOrFail();
        $studentUser = User::where('email', 'siswa@bimbel.test')->firstOrFail();

        // Admin sees admin-tailored guide steps, localStorage key & reopen button
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-storage-key="bimbel_onboarding_seen_v1_admin"', false)
            ->assertSee('data-role="admin"', false)
            ->assertSee('window.localStorage', false)
            ->assertSee('openOnboardingGuide()', false)
            ->assertSee('Panduan Fitur')
            ->assertSee('Rekap Honor Tutor');

        // Tutor sees tutor-tailored guide steps without admin-only links
        $this->actingAs($tutor)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-storage-key="bimbel_onboarding_seen_v1_tutor"', false)
            ->assertSee('data-role="tutor"', false)
            ->assertSee('Panduan Cepat untuk Tutor')
            ->assertDontSee('Identitas Lembaga, Logo &amp; Bahasa', false);

        // Student sees student-tailored guide steps
        $this->actingAs($studentUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-storage-key="bimbel_onboarding_seen_v1_student"', false)
            ->assertSee('data-role="student"', false)
            ->assertSee('Selamat Datang di Portal Siswa');
    }

    public function test_artisan_command_generates_one_student_account(): void
    {
        $this->artisan('bimbel:create-student', [
            '--name' => 'Siswa Baru CLI',
            '--email' => 'siswacli@bimbel.test',
            '--password' => 'rahasia123',
        ])->assertSuccessful();

        $this->assertDatabaseHas('students', ['full_name' => 'Siswa Baru CLI']);
        $this->assertDatabaseHas('users', [
            'email' => 'siswacli@bimbel.test',
            'role' => User::ROLE_STUDENT,
        ]);
    }

    public function test_auto_student_account_generation_csv_email_and_password_reset(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();

        // 1. Manual creation with blank email -> auto-generates @student.local & password = NIS
        $this->actingAs($admin)->post(route('students.store'), [
            'full_name' => 'Siswa Auto Akun',
            'is_active' => '1',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('full_name', 'Siswa Auto Akun')->with('user')->firstOrFail();
        $this->assertNotNull($student->user_id);
        $this->assertStringEndsWith('@student.local', $student->user->email);
        $this->assertTrue(Hash::check($student->student_number, $student->user->password));

        // 2. Manual creation with explicit email
        $this->actingAs($admin)->post(route('students.store'), [
            'full_name' => 'Siswa Email Manual',
            'email' => 'manual.siswa@example.com',
            'is_active' => '1',
        ])->assertRedirect(route('students.index'));

        $manualStudent = Student::where('full_name', 'Siswa Email Manual')->with('user')->firstOrFail();
        $this->assertEquals('manual.siswa@example.com', $manualStudent->user->email);

        // 3. CSV import with one explicit email and one blank email
        $csvContent = "full_name,email,gender,birth_date,phone,parent_name,parent_phone,address\n"
            . "CSV Satu,csv.satu@example.com,male,2010-01-01,08120001,Wali Satu,08120002,Jl. Satu\n"
            . "CSV Dua,,female,2010-02-02,08120003,Wali Dua,08120004,Jl. Dua\n";
        $file = UploadedFile::fake()->createWithContent('import.csv', $csvContent);

        $this->actingAs($admin)->post(route('students.import'), ['csv_file' => $file])
            ->assertRedirect(route('students.index'));

        $csvOne = Student::where('full_name', 'CSV Satu')->with('user')->firstOrFail();
        $csvTwo = Student::where('full_name', 'CSV Dua')->with('user')->firstOrFail();
        $this->assertEquals('csv.satu@example.com', $csvOne->user->email);
        $this->assertStringEndsWith('@student.local', $csvTwo->user->email);

        // 4. Reset password to NIS
        $student->user->update(['password' => Hash::make('custom-old-pass')]);
        $this->actingAs($admin)->patch(route('students.reset-password', $student))
            ->assertRedirect();

        $this->assertTrue(Hash::check($student->student_number, $student->user->fresh()->password));
    }

    public function test_tutor_absence_with_substitute_and_cancelled_session_honor_recap(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $budi = User::where('email', 'budi@bimbel.test')->firstOrFail();
        $siti = User::where('email', 'siti@bimbel.test')->firstOrFail();
        $andi = User::where('email', 'andi@bimbel.test')->firstOrFail();
        $class = CourseClass::where('tutor_id', $budi->id)->with('students')->firstOrFail();
        $student = $class->students->firstOrFail();

        // 1. Cancelled session does NOT create attendance records or credit honor
        $cancelDate = now()->toDateString();
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $cancelDate,
            'status' => 'cancelled',
            'topic' => 'Tutor sakit mendadak',
            'attendances' => [
                $student->id => ['status' => 'absent'],
            ],
        ])->assertRedirect();

        $cancelledSession = TeachingSession::where('course_class_id', $class->id)->whereDate('session_date', $cancelDate)->firstOrFail();
        $this->assertEquals('cancelled', $cancelledSession->status);
        $this->assertEquals(0, $cancelledSession->attendances()->count());

        // 2. Rescheduled session does NOT create attendance records or credit honor
        $reschedDate = now()->subDays(5)->toDateString();
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $reschedDate,
            'status' => 'rescheduled',
            'rescheduled_to' => now()->addDays(2)->toDateString(),
            'topic' => 'Dipindah ke akhir pekan',
        ])->assertRedirect();

        $reschedSession = TeachingSession::where('course_class_id', $class->id)->whereDate('session_date', $reschedDate)->firstOrFail();
        $this->assertEquals('rescheduled', $reschedSession->status);
        $this->assertEquals(0, $reschedSession->attendances()->count());

        $beforeAndiSubstitute = TeachingSession::where('status', 'substituted')
            ->where('substitute_tutor_id', $andi->id)
            ->whereYear('session_date', now()->year)
            ->whereMonth('session_date', now()->month)
            ->count();

        // 3. Substituted session on today's date credits honor to Andi (not Siti)
        $sitiClass = CourseClass::where('tutor_id', $siti->id)->firstOrFail();
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $sitiClass->id,
            'session_date' => now()->toDateString(),
            'status' => 'substituted',
            'substitute_tutor_id' => $andi->id,
            'topic' => 'Sesi Pengganti Desember',
        ])->assertRedirect();

        // 4. Recap for current month credits substituted session to Andi (not Siti) and excludes cancelled/rescheduled
        $response = $this->actingAs($admin)->get(route('tutors.recap', [
            'month' => now()->month,
            'year' => now()->year,
        ]))->assertOk();

        $tutors = $response->viewData('tutors')->keyBy('id');
        $this->assertEquals(0, $tutors[$siti->id]->credited_sessions_count);
        $this->assertEquals($beforeAndiSubstitute + 1, $tutors[$andi->id]->substitute_sessions_count);
    }

    public function test_cancelled_session_notifies_only_enrolled_students_and_skips_internal_emails(): void
    {
        $this->seed();
        Mail::fake();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $class = CourseClass::with('students.user')->firstOrFail();
        $enrolledIds = $class->students->pluck('id')->all();

        // Find a student NOT enrolled in this class
        $outsider = Student::whereNotIn('id', $enrolledIds)->firstOrFail();

        // Give one enrolled student a real external email (first student has siswa@bimbel.test; others have @student.local)
        $firstEnrolledUser = $class->students->first()->user;
        $firstEnrolledUser->update(['email' => 'ahmad.real@example.com']);

        $cancelDate = now()->toDateString();
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $cancelDate,
            'status' => 'cancelled',
            'topic' => 'Tutor berhalangan hadir',
            'journal_notes' => 'Diganti minggu depan',
        ])->assertRedirect();

        $session = TeachingSession::where('course_class_id', $class->id)->whereDate('session_date', $cancelDate)->firstOrFail();

        // Targeted: only enrolled students receive notification, outsider does not
        $this->assertEquals(count($enrolledIds), SessionNotification::where('teaching_session_id', $session->id)->count());
        $this->assertDatabaseMissing('session_notifications', [
            'teaching_session_id' => $session->id,
            'student_id' => $outsider->id,
        ]);

        // Selective email: only non-internal email receives mail (skipping @student.local)
        Mail::assertSent(SessionCancelledMail::class, 1);
        Mail::assertSent(SessionCancelledMail::class, fn ($mail) => $mail->hasTo('ahmad.real@example.com'));

        // Minor edit on same cancelled session does NOT duplicate notifications or resend mail
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => $cancelDate,
            'status' => 'cancelled',
            'topic' => 'Tutor berhalangan hadir (Update)',
        ])->assertRedirect();

        $this->assertEquals(count($enrolledIds), SessionNotification::where('teaching_session_id', $session->id)->count());
        Mail::assertSent(SessionCancelledMail::class, 1);

        // Ready-to-copy block on session show page & student portal notification + mark as read
        $this->actingAs($admin)->get(route('attendances.show', $session))
            ->assertOk()
            ->assertSee('Salin Pengumuman Pembatalan')
            ->assertSee($class->name);

        $this->actingAs($firstEnrolledUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Pemberitahuan Pembatalan Kelas')
            ->assertSee('Tutor berhalangan hadir (Update)');

        $notif = SessionNotification::where('student_id', $firstEnrolledUser->student_id)->firstOrFail();
        $this->actingAs($firstEnrolledUser)->patch(route('notifications.read', $notif))->assertRedirect();
        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_pwa_manifest_icons_service_worker_and_layout_links_exist(): void
    {
        $this->seed();

        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192x192.png'));
        $this->assertFileExists(public_path('icons/icon-512x512.png'));

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertEquals('standalone', $manifest['display']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false);

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false);
    }

    public function test_demo_mode_limits_creation_protects_seeded_accounts_and_cleans_up_expired_records(): void
    {
        $this->seed();
        Storage::fake('public');

        config(['app.demo_mode' => true, 'app.demo_ttl_minutes' => 30]);

        // Login page shows one-click demo fill buttons when DEMO_MODE=true
        $this->get('/login')
            ->assertOk()
            ->assertSee("fillDemo('admin@bimbel.test'", false);

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $seededStudent = Student::where('is_seeded', true)->firstOrFail();

        // Seeded accounts are protected from password reset & deletion
        $this->actingAs($admin)->patch(route('students.reset-password', $seededStudent))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($admin)->delete(route('students.destroy', $seededStudent))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('students', ['id' => $seededStudent->id]);

        // 1st creation succeeds
        $this->actingAs($admin)->post(route('programs.store'), [
            'code' => 'DEMO-01',
            'name' => 'Program Demo Satu',
            'monthly_fee' => 250000,
            'duration_months' => 3,
            'is_active' => '1',
        ])->assertRedirect(route('programs.index'));

        $this->assertDatabaseHas('programs', ['code' => 'DEMO-01', 'is_seeded' => false]);

        // 2nd creation also succeeds in DEMO_MODE (no creation cap)
        $this->actingAs($admin)->post(route('programs.store'), [
            'code' => 'DEMO-02',
            'name' => 'Program Demo Dua',
            'monthly_fee' => 250000,
            'duration_months' => 3,
            'is_active' => '1',
        ])->assertRedirect(route('programs.index'));

        $this->assertDatabaseHas('programs', ['code' => 'DEMO-02', 'is_seeded' => false]);

        // Create an expired non-seeded student with photo and verify demo:cleanup removes it while keeping seeded records
        $photo = UploadedFile::fake()->image('demo-avatar.jpg', 200, 200);
        $photoPath = $photo->store('students/photos', 'public');
        $expiredStudent = Student::create([
            'student_number' => 'SIS-DEMO-9999',
            'full_name' => 'Siswa Demo Expired',
            'photo_path' => $photoPath,
            'is_active' => true,
        ]);
        \Illuminate\Support\Facades\DB::table('students')
            ->where('id', $expiredStudent->id)
            ->update(['created_at' => now()->subMinutes(60)]);

        $this->artisan('demo:cleanup')->assertSuccessful();

        $this->assertDatabaseMissing('students', ['id' => $expiredStudent->id]);
        Storage::disk('public')->assertMissing($photoPath);
        $this->assertDatabaseHas('students', ['id' => $seededStudent->id]);
    }

    public function test_security_hardening_svg_sanitization_csv_formula_escaping_and_role_validation(): void
    {
        $this->seed();
        Storage::fake('public');

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();

        // 1. Malicious SVG logo upload is sanitized (strips <script> and onload)
        $maliciousSvg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert("xss")</script><rect width="10" height="10"/></svg>';
        $svgFile = UploadedFile::fake()->createWithContent('evil.svg', $maliciousSvg);

        $this->actingAs($admin)->put(route('settings.institution.update'), [
            'institution_name' => 'Safe Academy',
            'logo' => $svgFile,
        ])->assertRedirect(route('settings.institution.edit'));

        $storedSvg = Storage::disk('public')->get(InstitutionSetting::current()->logo_path);
        $this->assertStringNotContainsString('<script>', $storedSvg);
        $this->assertStringNotContainsString('onload=', $storedSvg);
        $this->assertStringContainsString('<rect', $storedSvg);

        // 2. CSV Formula Injection neutralization
        $this->assertEquals("'=CMD()", \App\Support\CsvHelper::sanitizeCell('=CMD()'));
        $this->assertEquals("'+1+1", \App\Support\CsvHelper::sanitizeCell('+1+1'));
        $this->assertEquals("'-1", \App\Support\CsvHelper::sanitizeCell('-1'));
        $this->assertEquals("'@SUM(A1)", \App\Support\CsvHelper::sanitizeCell('@SUM(A1)'));
        $this->assertEquals('Normal Name', \App\Support\CsvHelper::sanitizeCell('Normal Name'));

        // 3. Cannot assign a student user ID as substitute_tutor_id
        $studentUser = User::where('role', User::ROLE_STUDENT)->firstOrFail();
        $class = CourseClass::firstOrFail();
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => now()->toDateString(),
            'status' => 'substituted',
            'substitute_tutor_id' => $studentUser->id,
            'topic' => 'Test Invalid Tutor',
        ])->assertSessionHasErrors('substitute_tutor_id');
    }

    public function test_database_resilience_config_and_transient_error_detection(): void
    {
        if (extension_loaded('pdo_mysql')) {
            $options = config('database.connections.mysql.options');
            $this->assertArrayHasKey(\PDO::ATTR_TIMEOUT, $options);
            $this->assertGreaterThanOrEqual(10, $options[\PDO::ATTR_TIMEOUT]);
        }

        $this->assertTrue(\App\Support\DatabaseResilience::isTransientConnectionError(
            new \PDOException('SQLSTATE[HY000] [2002] Connection refused', 2002)
        ));
        $this->assertTrue(\App\Support\DatabaseResilience::isTransientConnectionError(
            new \PDOException('SQLSTATE[HY000] [2006] MySQL server has gone away', 2006)
        ));
        $this->assertFalse(\App\Support\DatabaseResilience::isTransientConnectionError(
            new \PDOException('SQLSTATE[HY000] [1045] Access denied for user', 1045)
        ));

        \App\Support\DatabaseResilience::ensureConnected();
        $this->assertTrue(true);
    }

    public function test_new_visitors_start_as_guest_and_inactive_sessions_are_invalidated(): void
    {
        $this->seed();

        // 1. Fresh visitor hitting / or /dashboard is never auto-logged in
        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $loginResponse->headers->get('Cache-Control'));
        $this->assertGuest();

        // 2. Inactive user session is cleanly logged out and redirected to /login
        $studentUser = User::where('role', User::ROLE_STUDENT)->firstOrFail();
        $studentUser->update(['is_active' => false]);

        $this->actingAs($studentUser)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_student_can_manage_web_push_subscriptions_and_vapid_command_works(): void
    {
        $this->seed();
        $studentUser = User::where('role', User::ROLE_STUDENT)->firstOrFail();

        $endpoint = 'https://fcm.googleapis.com/fcm/send/example-subscription-token';

        $this->actingAs($studentUser)->postJson(route('push-subscriptions.store'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BOr7ExamplePublicKey12345',
                'auth' => 'AuthSecret12345',
            ],
            'contentEncoding' => 'aes128gcm',
        ])->assertOk()->assertJson(['status' => 'subscribed']);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $studentUser->id,
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        // Unconfigured VAPID keys safely no-op without throwing
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);
        $this->assertSame(0, app(\App\Services\WebPushService::class)->sendToUser($studentUser, [
            'title' => 'Test',
            'body' => 'Test body',
        ]));

        $this->actingAs($studentUser)->deleteJson(route('push-subscriptions.destroy'), [
            'endpoint' => $endpoint,
        ])->assertOk()->assertJson(['status' => 'unsubscribed']);

        // SSRF / non-HTTPS / private IP push endpoints are rejected
        $this->actingAs($studentUser)->postJson(route('push-subscriptions.store'), [
            'endpoint' => 'http://127.0.0.1:8080/internal-hook',
            'keys' => ['p256dh' => 'key', 'auth' => 'auth'],
        ])->assertStatus(422);

        $this->actingAs($studentUser)->postJson(route('push-subscriptions.store'), [
            'endpoint' => 'https://169.254.169.254/latest/meta-data',
            'keys' => ['p256dh' => 'key', 'auth' => 'auth'],
        ])->assertStatus(422);

        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint_hash' => hash('sha256', $endpoint),
        ]);

        $this->artisan('webpush:vapid')->assertSuccessful();
    }

    public function test_both_admin_and_tutor_trigger_web_push_when_cancelling_class_session(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $tutor = User::where('email', 'budi@bimbel.test')->firstOrFail();
        $studentUser = User::where('email', 'siswa@bimbel.test')->firstOrFail();
        $class = CourseClass::where('tutor_id', $tutor->id)->firstOrFail();

        \App\Models\PushSubscription::create([
            'user_id' => $studentUser->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/tutor-cancel-test',
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/tutor-cancel-test'),
            'public_key' => 'BOr7ExamplePublicKey12345',
            'auth_token' => 'AuthSecret12345',
        ]);

        $notifiedUserIds = [];
        $mockPush = \Mockery::mock(\App\Services\WebPushService::class);
        $mockPush->shouldReceive('sendToUser')
            ->atLeast()->times(2)
            ->withArgs(function (User $u, array $payload) use (&$notifiedUserIds) {
                $notifiedUserIds[] = $u->id;

                return ! empty($payload['title']);
            })
            ->andReturn(1);
        $this->app->instance(\App\Services\WebPushService::class, $mockPush);

        // 1. Tutor cancels their own class session
        $this->actingAs($tutor)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => now()->addDays(2)->toDateString(),
            'status' => 'cancelled',
            'topic' => 'Tutor Berhalangan',
            'journal_notes' => 'Diganti minggu depan',
        ])->assertRedirect();

        $this->assertContains($studentUser->id, $notifiedUserIds);
        $notifiedUserIds = [];

        // 2. Admin cancels another date on the same class session
        $this->actingAs($admin)->post('/attendances', [
            'course_class_id' => $class->id,
            'session_date' => now()->addDays(3)->toDateString(),
            'status' => 'cancelled',
            'topic' => 'Libur Lembaga',
        ])->assertRedirect();

        $this->assertContains($studentUser->id, $notifiedUserIds);
    }

    public function test_english_locale_translates_all_feature_pages_without_raw_keys(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@bimbel.test')->firstOrFail();
        $studentUser = User::where('email', 'siswa@bimbel.test')->firstOrFail();

        $this->actingAs($admin)->get(route('locale.switch', 'en'))->assertRedirect();

        $adminPages = [
            '/programs' => ['Course Programs Management', '+ Add Program', 'Active'],
            '/classes' => ['Classes & Schedule Management', '+ Add Class', 'Saturday, Sunday'],
            '/attendances' => ['Student Attendance & Teaching Journal', 'Open Attendance Form'],
            '/students' => ['Students & Class Enrollment', '+ Register New Student'],
            '/tuitions' => ['Tuition Billing & Payments Management', 'Generate Bulk Tuition', '+ Create Invoice'],
            '/certificates' => ['Graduation Certificates Management', '+ Issue Certificate'],
            '/tutors' => ['Tutors / Instructors Management', '+ Add Tutor', '1 class'],
            '/tutors/recap' => ['Teaching Sessions & Tutor Pay Recap', 'Estimated Pay', '1 session cancelled or rescheduled this period (excluded from pay).'],
        ];

        foreach ($adminPages as $uri => $expectedTexts) {
            $response = $this->actingAs($admin)->get($uri)->assertOk();
            foreach ($expectedTexts as $text) {
                $response->assertSee($text);
            }
            $response->assertDontSee('app.');
        }

        $this->actingAs($admin)->get('/programs/create')
            ->assertOk()
            ->assertSee('Monthly Tuition Fee')
            ->assertDontSee('Monthly Tuition Fee (Rp)')
            ->assertSee('value="120"', false)
            ->assertSee('step="any"', false);

        $this->actingAs($admin)->get('/tutors/create')
            ->assertOk()
            ->assertSee('Pay Rate per Session')
            ->assertSee('value="35"', false);

        $this->actingAs($admin)->get('/tuitions/create')
            ->assertOk()
            ->assertSee('Amount')
            ->assertSee('value="120"', false);

        $this->actingAs($studentUser)->get(route('locale.switch', 'en'))->assertRedirect();
        $this->actingAs($studentUser)->get('/dashboard')
            ->assertOk()
            ->assertSee('Student Portal')
            ->assertSee('My Class Schedule')
            ->assertSee('Tuition Billing Status')
            ->assertDontSee('app.');
    }
}
