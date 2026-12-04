@extends('layouts.app')

@section('title', __('app.nav_dashboard'))
@section('header', __('app.dashboard_header'))

@section('content')
<div class="space-y-6">
    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg border border-slate-200/90 p-5">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('app.active_students') }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-2 font-mono tabular-nums tracking-tight">{{ number_format($activeStudentsCount) }}</p>
            <p class="text-xs text-slate-500 mt-1.5">{{ __('app.registered_students_hint') }}</p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/90 p-5">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('app.active_classes_programs') }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-2 font-mono tabular-nums tracking-tight">{{ $activeClassesCount }} <span class="text-sm font-sans font-normal text-slate-500">/ {{ $activeProgramsCount }} {{ __('app.dashboard_programs_short') }}</span></p>
            <p class="text-xs text-slate-500 mt-1.5">{{ __('app.running_batches_hint') }}</p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/90 border-t-2 border-t-slate-900 p-5">
            <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('app.monthly_tuition_revenue') }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-2 font-mono tabular-nums tracking-tight">{{ \App\Support\Currency::format($currentMonthRevenue) }}</p>
            <p class="text-xs text-slate-500 mt-1.5">{{ now()->translatedFormat('F Y') }}</p>
        </div>

        <div class="bg-white rounded-lg border border-slate-200/90 border-t-2 border-t-orange-600 p-5">
            <p class="text-[11px] font-semibold text-orange-700 uppercase tracking-wider">{{ __('app.unpaid_tuitions') }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-2 font-mono tabular-nums tracking-tight">{{ number_format($unpaidTuitionsCount) }}</p>
            <p class="text-xs text-slate-500 mt-1.5">{{ __('app.awaiting_payment_hint') }}</p>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        @php
            $totalMonthlyTarget = $currentMonthRevenue + $currentMonthUnpaidAmount;
            $collectionRate = $totalMonthlyTarget > 0 ? round(($currentMonthRevenue / $totalMonthlyTarget) * 100) : 0;
        @endphp
        <!-- Monthly Revenue vs Unpaid Summary -->
        <div class="bg-white rounded-lg border border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('app.monthly_billing_summary') }} ({{ now()->translatedFormat('F Y') }})</h2>
                </div>
                <span class="font-mono text-sm font-bold text-slate-900">{{ $collectionRate }}% {{ __('app.collected') }}</span>
            </div>
            <div class="w-full h-2.5 bg-stone-200 rounded-full overflow-hidden">
                <div class="h-full bg-orange-600 rounded-full" style="width: {{ $collectionRate }}%"></div>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between text-xs text-slate-600 gap-2">
                <span>{{ __('app.paid_label') }}: <strong class="font-mono text-slate-900">{{ \App\Support\Currency::format($currentMonthRevenue) }}</strong></span>
                <span>{{ __('app.unpaid_this_month_label') }}: <strong class="font-mono text-orange-700">{{ \App\Support\Currency::format($currentMonthUnpaidAmount) }}</strong></span>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Today's Schedule -->
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-stone-50/60">
                <div>
                    <h2 class="font-bold text-sm text-slate-900">{{ __('app.today_schedule') }} ({{ \App\Models\CourseClass::localizeDays($todayName) }})</h2>
                </div>
                <a href="{{ route('attendances.create') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700">{{ __('app.input_attendance') }}</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($todayClasses as $class)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-stone-50">
                        <div class="min-w-0">
                            <p class="font-semibold text-sm text-slate-900 truncate">{{ $class->name }}</p>
                            <p class="text-xs text-slate-500 truncate">
                                {{ $class->program->name }} • {{ __('app.tutor_label') }}: {{ $class->tutor?->name ?? __('app.not_assigned') }}
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-mono font-medium bg-slate-900 text-white">
                                {{ $class->scheduleTimeRange() }}
                            </span>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $class->room ?: __('app.general_room') }} • {{ trans_choice('app.students_count_label', $class->students_count, ['count' => $class->students_count]) }}</p>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">
                        {{ __('app.dashboard_no_classes_day', ['day' => \App\Models\CourseClass::localizeDays($todayName)]) }}
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Unpaid Tuitions (Admin) OR Recent Sessions (Tutor) -->
        @if(auth()->user()->isAdmin())
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-stone-50/60">
                    <div>
                        <h2 class="font-bold text-sm text-slate-900">{{ __('app.unpaid_invoices_title') }}</h2>
                    </div>
                    <a href="{{ route('tuitions.index', ['status' => 'unpaid']) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700">{{ __('app.view_all') }} &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($unpaidInvoices as $invoice)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-stone-50">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 truncate">{{ $invoice->student->full_name }}</p>
                                <p class="text-xs text-slate-500 truncate font-mono">{{ $invoice->invoice_number }} <span class="font-sans">• {{ $invoice->periodLabel() }}</span></p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-bold font-mono text-slate-900">{{ $invoice->formattedAmount() }}</p>
                                <p class="text-[11px] {{ $invoice->isOverdue() ? 'text-red-600 font-semibold' : 'text-orange-600' }}">
                                    {{ __('app.dashboard_due_prefix', ['date' => $invoice->due_date->format('d/m/Y')]) }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-500">
                            {{ __('app.dashboard_all_paid') }}
                        </div>
                    @endforelse
                </div>
            </div>
        @else
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-stone-50/60">
                    <div>
                        <h2 class="font-bold text-sm text-slate-900">{{ __('app.recent_journals') }}</h2>
                    </div>
                    <a href="{{ route('attendances.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700">{{ __('app.view_all') }} &rarr;</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentSessions as $session)
                        <a href="{{ route('attendances.show', $session) }}" class="block px-5 py-3.5 hover:bg-stone-50">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-sm text-slate-900 truncate">{{ $session->topic }}</p>
                                <span class="text-xs font-mono text-slate-500 shrink-0">{{ $session->session_date->format('d/m/Y') }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $session->courseClass->name }} • {{ trans_choice('app.class_recorded_students', $session->attendances_count, ['count' => $session->attendances_count]) }}</p>
                        </a>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-500">
                            {{ __('app.dashboard_no_journals') }}
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
