<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseClassController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstitutionSettingController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TuitionController;
use App\Http\Controllers\TutorController;
use App\Http\Middleware\SetLocale;
use App\Models\SessionNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => Auth::check() ? redirect()->route('dashboard') : redirect()->route('login'));

if (app()->environment('local')) {
    Route::view('/gumroad-preview', 'gumroad-preview')->name('gumroad.preview');
}

Route::get('/locale/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED_LOCALES, true), 404);

    $request->session()->put('locale', $locale);

    if ($request->user()) {
        $request->user()->update(['locale' => $locale]);
    }

    return back();
})->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/onboarding/complete', function (Request $request) {
        $request->user()->update(['onboarding_completed_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back();
    })->name('onboarding.complete');

    Route::patch('/notifications/{notification}/read', function (Request $request, SessionNotification $notification) {
        $user = $request->user();
        abort_unless($user->isStudent() && $user->student_id === $notification->student_id, 403);

        $notification->update(['read_at' => now()]);

        return back();
    })->name('notifications.read');

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push-subscriptions.destroy');

    // Shared routes for Admin & Tutor
    Route::middleware('role:admin,tutor')->group(function () {
        Route::get('/classes', [CourseClassController::class, 'index'])->name('classes.index');
        Route::get('/classes/{courseClass}', [CourseClassController::class, 'show'])
            ->whereNumber('courseClass')
            ->name('classes.show');

        Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
        Route::get('/attendances/create', [AttendanceController::class, 'create'])->name('attendances.create');
        Route::post('/attendances', [AttendanceController::class, 'store'])->middleware('demo.limit')->name('attendances.store');
        Route::get('/attendances/{session}', [AttendanceController::class, 'show'])->name('attendances.show');
    });

    // Admin-only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
        Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
        Route::post('/programs', [ProgramController::class, 'store'])->middleware('demo.limit')->name('programs.store');
        Route::get('/programs/{program}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
        Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');

        Route::get('/classes/create', [CourseClassController::class, 'create'])->name('classes.create');
        Route::post('/classes', [CourseClassController::class, 'store'])->middleware('demo.limit')->name('classes.store');
        Route::get('/classes/{courseClass}/edit', [CourseClassController::class, 'edit'])->name('classes.edit');
        Route::put('/classes/{courseClass}', [CourseClassController::class, 'update'])->name('classes.update');
        Route::delete('/classes/{courseClass}', [CourseClassController::class, 'destroy'])->name('classes.destroy');

        Route::get('/tutors/recap', [TutorController::class, 'recap'])->name('tutors.recap');
        Route::get('/tutors', [TutorController::class, 'index'])->name('tutors.index');
        Route::get('/tutors/create', [TutorController::class, 'create'])->name('tutors.create');
        Route::post('/tutors', [TutorController::class, 'store'])->middleware('demo.limit')->name('tutors.store');
        Route::get('/tutors/{tutor}/edit', [TutorController::class, 'edit'])->name('tutors.edit');
        Route::put('/tutors/{tutor}', [TutorController::class, 'update'])->middleware('demo.limit')->name('tutors.update');
        Route::delete('/tutors/{tutor}', [TutorController::class, 'destroy'])->middleware('demo.limit')->name('tutors.destroy');

        Route::get('/students/export', [StudentController::class, 'exportCsv'])->name('students.export');
        Route::get('/students/template', [StudentController::class, 'downloadTemplate'])->name('students.template');
        Route::post('/students/import', [StudentController::class, 'importCsv'])->middleware('demo.limit')->name('students.import');
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->middleware('demo.limit')->name('students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('demo.limit')->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->middleware('demo.limit')->name('students.destroy');
        Route::patch('/students/{student}/reset-password', [StudentController::class, 'resetPassword'])->middleware('demo.limit')->name('students.reset-password');
        Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.id-card');

        Route::get('/tuitions', [TuitionController::class, 'index'])->name('tuitions.index');
        Route::get('/tuitions/export', [TuitionController::class, 'exportCsv'])->name('tuitions.export');
        Route::get('/tuitions/create', [TuitionController::class, 'create'])->name('tuitions.create');
        Route::post('/tuitions', [TuitionController::class, 'store'])->middleware('demo.limit')->name('tuitions.store');
        Route::post('/tuitions/generate-monthly', [TuitionController::class, 'generateMonthly'])->middleware('demo.limit')->name('tuitions.generate');
        Route::patch('/tuitions/{tuition}/mark-paid', [TuitionController::class, 'markPaid'])->name('tuitions.mark-paid');
        Route::delete('/tuitions/{tuition}', [TuitionController::class, 'destroy'])->name('tuitions.destroy');
        Route::get('/tuitions/{tuition}/receipt', [TuitionController::class, 'receipt'])->name('tuitions.receipt');

        Route::get('/certificates/design', [CertificateController::class, 'design'])->name('certificates.design');
        Route::put('/certificates/design', [CertificateController::class, 'updateDesign'])->name('certificates.design.update');
        Route::get('/certificates', [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/create', [CertificateController::class, 'create'])->name('certificates.create');
        Route::post('/certificates', [CertificateController::class, 'store'])->middleware('demo.limit')->name('certificates.store');
        Route::delete('/certificates/{certificate}', [CertificateController::class, 'destroy'])->name('certificates.destroy');
        Route::get('/certificates/{certificate}/print', [CertificateController::class, 'print'])->name('certificates.print');

        Route::get('/settings/institution', [InstitutionSettingController::class, 'edit'])->name('settings.institution.edit');
        Route::put('/settings/institution', [InstitutionSettingController::class, 'update'])->name('settings.institution.update');
    });
});
