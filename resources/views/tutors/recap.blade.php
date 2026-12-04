@extends('layouts.app')

@section('title', __('app.tutors_recap_title'))
@section('header', __('app.tutors_recap_header'))

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white rounded-lg border border-slate-200 p-4">
        <form method="GET" action="{{ route('tutors.recap') }}" class="flex flex-wrap items-center gap-2">
            <select name="month" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
                @foreach($months as $num => $name)
                    <option value="{{ $num }}" {{ $month === $num ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" min="2020" max="2100"
                class="w-24 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
            <button type="submit" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold">
                {{ __('app.tutors_show_recap_btn') }}
            </button>
        </form>
        <a href="{{ route('tutors.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700">&larr; {{ __('app.tutors_manage_link') }}</a>
    </div>

    @if($unheldSessionsCount > 0)
        <div class="rounded-lg bg-stone-100 border border-slate-300 px-4 py-3 text-xs text-slate-700">
            {{ trans_choice('app.unheld_sessions_note', $unheldSessionsCount, ['count' => $unheldSessionsCount]) }}
        </div>
    @endif

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">{{ __('app.tutors_name_col') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.tutors_rate_col') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.regular_sessions') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.substitute_sessions') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.total_billable_sessions') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.tutors_est_honor_col') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php $grandTotalHonor = 0; $grandTotalSessions = 0; @endphp
                    @forelse($tutors as $tutor)
                        @php
                            $sessionsCount = $tutor->credited_sessions_count;
                            $totalHonor = $sessionsCount * $tutor->honor_per_session;
                            $grandTotalHonor += $totalHonor;
                            $grandTotalSessions += $sessionsCount;
                        @endphp
                        <tr class="hover:bg-stone-50">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $tutor->name }}</p>
                                <p class="text-xs text-slate-500">{{ $tutor->specialty ?: '-' }} • {{ trans_choice('app.classes_count_label', $tutor->course_classes_count, ['count' => $tutor->course_classes_count]) }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-slate-700 tabular-nums">{{ \App\Support\Currency::format($tutor->honor_per_session) }}</td>
                            <td class="px-5 py-3.5 font-mono text-slate-700 tabular-nums">{{ $tutor->regular_sessions_count }}</td>
                            <td class="px-5 py-3.5 font-mono text-orange-700 tabular-nums">{{ $tutor->substitute_sessions_count }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded bg-slate-100 text-slate-900 font-mono text-xs font-semibold tabular-nums">
                                    {{ trans_choice('app.sessions_count_label', $sessionsCount, ['count' => $sessionsCount]) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono font-bold text-orange-700 tabular-nums">
                                {{ \App\Support\Currency::format($totalHonor) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">{{ __('app.tutors_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($tutors->isNotEmpty())
                    <tfoot class="bg-stone-50 border-t border-slate-200 font-bold text-slate-900">
                        <tr>
                            <td colspan="4" class="px-5 py-3.5 text-right text-xs uppercase tracking-wider">{{ __('app.tutors_total_period', ['month' => $months[$month] ?? $month, 'year' => $year]) }}</td>
                            <td class="px-5 py-3.5 font-mono tabular-nums">{{ trans_choice('app.sessions_count_label', $grandTotalSessions, ['count' => $grandTotalSessions]) }}</td>
                            <td class="px-5 py-3.5 font-mono text-orange-700 tabular-nums">{{ \App\Support\Currency::format($grandTotalHonor) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
