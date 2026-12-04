@extends('layouts.app')

@section('title', __('app.class_show_title') . ' - ' . $courseClass->name)
@section('header', __('app.class_show_header'))

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wide text-orange-600">{{ $courseClass->program->name }}</span>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">{{ $courseClass->name }}</h2>
            <p class="text-sm text-slate-600 mt-1">
                {{ __('app.tutor_label') }}: <strong>{{ $courseClass->tutor?->name ?? __('app.not_assigned') }}</strong> •
                {{ __('app.class_schedule_label') }}: {{ $courseClass->localizedScheduleDays() }} ({{ $courseClass->scheduleTimeRange() }}) •
                {{ __('app.class_room_short') }}: {{ $courseClass->room ?: __('app.general_room_short') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('attendances.create', ['course_class_id' => $courseClass->id]) }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                {{ __('app.class_record_attendance') }}
            </a>
            <a href="{{ route('classes.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">
                {{ __('app.back') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">{{ __('app.class_enrolled_students', ['count' => $courseClass->students->count()]) }}</h3>
                <span class="text-xs text-slate-500">{{ $courseClass->students->count() }} / {{ $courseClass->capacity }}</span>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($courseClass->students as $student)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $student->full_name }}</p>
                            <p class="text-xs text-slate-500 font-mono">{{ $student->student_number }} • {{ $student->phone ?: '-' }}</p>
                        </div>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('students.show', $student) }}" class="text-xs text-orange-600 hover:text-orange-800 font-medium">{{ __('app.class_profile_link') }}</a>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">{{ __('app.class_no_students') }}</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">{{ __('app.class_journal_history') }}</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($courseClass->teachingSessions as $session)
                    <a href="{{ route('attendances.show', $session) }}" class="block px-5 py-3.5 hover:bg-slate-50">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-900">{{ $session->topic }}</p>
                            <span class="text-xs text-slate-500">{{ $session->session_date->format('d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ $session->tutor?->name ?? '-' }} • {{ trans_choice('app.class_recorded_students', $session->attendances->count(), ['count' => $session->attendances->count()]) }}</p>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">{{ __('app.class_no_journals') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
