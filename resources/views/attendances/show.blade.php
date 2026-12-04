@extends('layouts.app')

@section('title', __('app.attendances_show_title'))
@section('header', __('app.attendances_show_header'))

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-orange-600">{{ $session->courseClass->program->name }} • {{ $session->courseClass->name }}</span>
                <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold bg-stone-100 text-slate-800 border border-slate-200">{{ $session->statusLabel() }}</span>
            </div>
            <h2 class="text-xl font-bold text-slate-900 mt-1">{{ $session->topic }}</h2>
            <p class="text-sm text-slate-600 mt-1">
                {{ __('app.attendances_date_label', ['date' => $session->session_date->format('d F Y')]) }}
                @if($session->status === 'substituted' && $session->substituteTutor)
                    • {{ __('app.substitute_tutor_label') }}: <strong>{{ $session->substituteTutor->name }}</strong> ({{ __('app.attendances_replacing_inline', ['name' => $session->tutor?->name ?? '-']) }})
                @else
                    • {{ __('app.tutor_label') }}: {{ $session->tutor?->name ?? '-' }}
                @endif
                @if($session->status === 'rescheduled' && $session->rescheduled_to)
                    • {{ __('app.rescheduled_to_label') }}: <strong class="font-mono">{{ $session->rescheduled_to->format('d/m/Y') }}</strong>
                @endif
            </p>
            @if($session->journal_notes)
                <p class="text-sm text-slate-700 mt-3 p-3 rounded-lg bg-slate-50 border border-slate-200">{{ $session->journal_notes }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('attendances.create', ['course_class_id' => $session->course_class_id, 'session_date' => $session->session_date->toDateString()]) }}" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold">
                {{ __('app.attendances_edit_btn') }}
            </a>
            <a href="{{ route('attendances.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">{{ __('app.back') }}</a>
        </div>
    </div>

    @if(! $session->isBillableForHonor())
        <div class="rounded-lg bg-stone-100 border border-slate-300 px-5 py-4 text-sm text-slate-700">
            {{ __('app.attendance_skipped_notice') }}
        </div>

        @if($session->status === 'cancelled')
            @php
                $copyMessage = "[" . config('bimbel.name') . "]\n"
                    . __('app.cancel_notice_heading') . "\n"
                    . __('app.nav_classes') . ": {$session->courseClass->name}\n"
                    . __('app.session_date_label') . ": {$session->session_date->format('d/m/Y')}\n"
                    . __('app.status') . ": " . __('app.session_status_cancelled') . "\n"
                    . __('app.cancel_reason_label') . ": {$session->topic}"
                    . ($session->journal_notes ? "\n{$session->journal_notes}" : '');
            @endphp
            <div class="bg-white rounded-lg border border-slate-200 p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ __('app.cancel_notice_heading') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ trans_choice('app.notified_students_count', $session->notifications->count(), ['count' => $session->notifications->count()]) }}</p>
                    </div>
                    <button type="button" id="copy-cancel-btn" onclick="copyCancelNotice()"
                        class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500 shrink-0">
                        {{ __('app.copy_cancel_notice') }}
                    </button>
                </div>
                <pre id="cancel-notice-text" class="bg-stone-50 border border-slate-200 rounded-md p-3.5 text-xs font-mono text-slate-800 whitespace-pre-wrap">{{ $copyMessage }}</pre>
            </div>
            <script>
                function copyCancelNotice() {
                    const text = document.getElementById('cancel-notice-text').innerText;
                    navigator.clipboard?.writeText(text);
                    const btn = document.getElementById('copy-cancel-btn');
                    btn.innerText = @json(__('app.copied_label'));
                }
            </script>
        @endif
    @else
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-semibold text-slate-900">{{ __('app.attendances_recap_heading') }}</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3">{{ __('app.student_number') }}</th>
                        <th class="px-5 py-3">{{ __('app.full_name') }}</th>
                        <th class="px-5 py-3">{{ __('app.status') }}</th>
                        <th class="px-5 py-3">{{ __('app.attendances_notes_col') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($session->attendances as $attendance)
                        @php
                            $badgeClass = match ($attendance->status) {
                                'present' => 'bg-emerald-50 text-emerald-700',
                                'excused' => 'bg-sky-50 text-sky-700',
                                'sick' => 'bg-amber-50 text-amber-700',
                                default => 'bg-red-50 text-red-700',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $attendance->student->student_number }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $attendance->student->full_name }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClass }}">
                                    {{ $attendance->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $attendance->notes ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
