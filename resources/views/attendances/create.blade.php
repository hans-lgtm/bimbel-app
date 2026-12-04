@extends('layouts.app')

@section('title', __('app.attendances_create_title'))
@section('header', __('app.attendances_create_header'))

@section('content')
<div class="space-y-6">
    <!-- Class & Date Selector -->
    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form method="GET" action="{{ route('attendances.create') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.attendances_choose_class_label') }}</label>
                <select name="course_class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">{{ __('app.attendances_select_class') }}</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ ($selectedClass && $selectedClass->id === $class->id) ? 'selected' : '' }}>
                            {{ $class->name }} ({{ $class->program->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.attendances_session_date') }}</label>
                <input type="date" name="session_date" value="{{ $sessionDate }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">
                    {{ __('app.attendances_load_students') }}
                </button>
            </div>
        </form>
    </div>

    @if($selectedClass)
        @php
            $currentSessionStatus = old('status', $existingSession?->status ?? 'completed');
        @endphp
        <form method="POST" action="{{ route('attendances.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="course_class_id" value="{{ $selectedClass->id }}">
            <input type="hidden" name="session_date" value="{{ $sessionDate }}">

            @if($existingSession)
                <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                    {{ __('app.attendances_duplicate_warning', ['class' => $selectedClass->name, 'date' => \Carbon\Carbon::parse($sessionDate)->format('d/m/Y')]) }}
                </div>
            @endif

            <div class="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
                <h3 class="font-semibold text-slate-900">{{ __('app.attendances_journal_heading', ['class' => $selectedClass->name]) }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.session_status_label') }} *</label>
                        <select name="status" id="session-status-select" onchange="toggleSessionStatusFields()" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                            @foreach($sessionStatuses as $statusKey)
                                <option value="{{ $statusKey }}" {{ $currentSessionStatus === $statusKey ? 'selected' : '' }}>
                                    {{ __('app.session_status_' . $statusKey) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="substitute-tutor-field" class="{{ $currentSessionStatus === 'substituted' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.substitute_tutor_label') }} *</label>
                        <select name="substitute_tutor_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                            <option value="">{{ __('app.select_substitute_tutor') }}</option>
                            @foreach($tutors as $tutor)
                                <option value="{{ $tutor->id }}" {{ old('substitute_tutor_id', $existingSession?->substitute_tutor_id) == $tutor->id ? 'selected' : '' }}>
                                    {{ $tutor->name }} {{ $tutor->specialty ? "({$tutor->specialty})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="rescheduled-to-field" class="{{ $currentSessionStatus === 'rescheduled' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.rescheduled_to_label') }} *</label>
                        <input type="date" name="rescheduled_to" value="{{ old('rescheduled_to', $existingSession?->rescheduled_to?->toDateString()) }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.attendances_topic_label') }}</label>
                    <input type="text" name="topic" value="{{ old('topic', $existingSession?->topic) }}" required
                        placeholder="{{ __('app.attendances_topic_placeholder') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.attendances_notes_label') }}</label>
                    <textarea name="journal_notes" rows="2" placeholder="{{ __('app.attendances_notes_placeholder') }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">{{ old('journal_notes', $existingSession?->journal_notes) }}</textarea>
                </div>
            </div>

            <div id="attendance-skipped-banner" class="{{ in_array($currentSessionStatus, ['cancelled', 'rescheduled'], true) ? '' : 'hidden' }} rounded-lg bg-stone-100 border border-slate-300 px-5 py-4 text-sm text-slate-700">
                {{ __('app.attendance_skipped_notice') }}
            </div>

            <div id="attendance-table-card" class="{{ in_array($currentSessionStatus, ['cancelled', 'rescheduled'], true) ? 'hidden' : '' }} bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">{{ __('app.attendances_student_list', ['count' => $students->count()]) }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">{{ __('app.student_number') }}</th>
                                <th class="px-5 py-3">{{ __('app.full_name') }}</th>
                                <th class="px-5 py-3">{{ __('app.attendances_status_col') }}</th>
                                <th class="px-5 py-3">{{ __('app.attendances_notes_col') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $student)
                                @php
                                    $currentRecord = $existingAttendances->get($student->id);
                                    $currentStatus = old("attendances.{$student->id}.status", $currentRecord?->status ?? 'present');
                                    $currentNotes = old("attendances.{$student->id}.notes", $currentRecord?->notes ?? '');
                                @endphp
                                <tr class="hover:bg-stone-50">
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $student->student_number }}</td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $student->full_name }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-3">
                                            @foreach($statusLabels as $key => $label)
                                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                    <input type="radio" name="attendances[{{ $student->id }}][status]" value="{{ $key }}"
                                                        {{ $currentStatus === $key ? 'checked' : '' }}
                                                        class="text-slate-900 focus:ring-slate-900">
                                                    <span class="text-xs font-medium text-slate-700">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <input type="text" name="attendances[{{ $student->id }}][notes]" value="{{ $currentNotes }}"
                                            placeholder="{{ __('app.optional_placeholder') }}"
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-slate-900 outline-none">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500">{{ __('app.attendances_no_students') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold transition">
                    {{ __('app.attendances_save_btn') }}
                </button>
                <a href="{{ route('attendances.index') }}" class="px-4 py-2.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-stone-50 text-sm font-medium">{{ __('app.cancel') }}</a>
            </div>
        </form>

        <script>
            function toggleSessionStatusFields() {
                const status = document.getElementById('session-status-select').value;
                document.getElementById('substitute-tutor-field').classList.toggle('hidden', status !== 'substituted');
                document.getElementById('rescheduled-to-field').classList.toggle('hidden', status !== 'rescheduled');

                const unheld = (status === 'cancelled' || status === 'rescheduled');
                document.getElementById('attendance-skipped-banner').classList.toggle('hidden', !unheld);
                document.getElementById('attendance-table-card').classList.toggle('hidden', unheld);
            }
        </script>
    @endif
</div>
@endsection
