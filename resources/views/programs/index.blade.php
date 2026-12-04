@extends('layouts.app')

@section('title', __('app.programs_title'))
@section('header', __('app.programs_header'))

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">{{ __('app.programs_desc') }}</p>
        <a href="{{ route('programs.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
            {{ __('app.add_program') }}
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">{{ __('app.program_code') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.program_name') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.program_monthly_fee') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.program_duration') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.program_classes_count') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.status') }}</th>
                        <th class="px-5 py-3.5 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($programs as $program)
                        <tr class="hover:bg-stone-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $program->code }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $program->name }}</p>
                                @if($program->description)
                                    <p class="text-xs text-slate-500 line-clamp-1">{{ $program->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono font-semibold text-slate-900">{{ $program->formattedMonthlyFee() }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ trans_choice('app.months_unit', $program->duration_months, ['count' => $program->duration_months]) }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ trans_choice('app.classes_count_label', $program->course_classes_count, ['count' => $program->course_classes_count]) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $program->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $program->is_active ? __('app.active') : __('app.inactive') }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('programs.edit', $program) }}" class="text-orange-600 hover:text-orange-800 font-medium text-xs">{{ __('app.edit') }}</a>
                                <form method="POST" action="{{ route('programs.destroy', $program) }}" class="inline" onsubmit="return confirm(@js(__('app.program_delete_confirm')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">{{ __('app.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">{{ __('app.program_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($programs->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $programs->links() }}</div>
        @endif
    </div>
</div>
@endsection
