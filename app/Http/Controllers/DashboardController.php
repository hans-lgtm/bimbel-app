<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Program;
use App\Models\Student;
use App\Models\TeachingSession;
use App\Models\Tuition;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $student = $user->student?->load([
                'courseClasses.program',
                'courseClasses.tutor',
                'tuitions.program',
                'attendances.teachingSession.courseClass',
                'certificates.program',
                'sessionNotifications.teachingSession.courseClass',
            ]);

            return view('student-portal', compact('student'));
        }

        $now = now();

        $daysMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $todayName = $daysMap[$now->dayOfWeekIso];

        $activeStudentsCount = Student::where('is_active', true)->count();
        $activeProgramsCount = Program::where('is_active', true)->count();
        $activeClassesCount = CourseClass::where('is_active', true)
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->count();

        $currentMonthRevenue = Tuition::where('status', Tuition::STATUS_PAID)
            ->whereYear('paid_at', $now->year)
            ->whereMonth('paid_at', $now->month)
            ->sum('amount');

        $currentMonthUnpaidAmount = Tuition::where('status', Tuition::STATUS_UNPAID)
            ->where('billing_year', $now->year)
            ->where('billing_month', $now->month)
            ->sum('amount');

        $unpaidTuitionsCount = Tuition::where('status', Tuition::STATUS_UNPAID)->count();

        $todayClasses = CourseClass::with(['program', 'tutor'])
            ->withCount('students')
            ->where('is_active', true)
            ->where('schedule_days', 'like', "%{$todayName}%")
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->orderBy('start_time')
            ->get();

        $unpaidInvoices = Tuition::with(['student', 'program'])
            ->where('status', Tuition::STATUS_UNPAID)
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $recentSessions = TeachingSession::with(['courseClass.program', 'tutor'])
            ->withCount('attendances')
            ->when($user->isTutor(), fn ($q) => $q->where('tutor_id', $user->id))
            ->orderByDesc('session_date')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'todayName',
            'activeStudentsCount',
            'activeProgramsCount',
            'activeClassesCount',
            'currentMonthRevenue',
            'currentMonthUnpaidAmount',
            'unpaidTuitionsCount',
            'todayClasses',
            'unpaidInvoices',
            'recentSessions'
        ));
    }
}
