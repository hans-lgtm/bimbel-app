@extends('layouts.app')

@section('title', __('app.tutors_title'))
@section('header', __('app.tutors_header'))

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">{{ __('app.tutors_desc') }}</p>
        <div class="flex items-center gap-2">
            <a href="{{ route('tutors.recap') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-800 text-sm font-semibold transition">
                {{ __('app.tutors_recap_btn') }}
            </a>
            <a href="{{ route('tutors.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
                {{ __('app.tutors_add_btn') }}
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">{{ __('app.tutors_name_col') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.email') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.tutors_specialty_col') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.tutors_classes_col') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.status') }}</th>
                        <th class="px-5 py-3.5 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tutors as $tutor)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                {{ $tutor->name }}
                                @if($tutor->phone)
                                    <p class="text-xs font-normal text-slate-500">{{ $tutor->phone }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $tutor->email }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $tutor->specialty ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ trans_choice('app.classes_count_label', $tutor->course_classes_count, ['count' => $tutor->course_classes_count]) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $tutor->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $tutor->is_active ? __('app.active') : __('app.inactive') }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('tutors.edit', $tutor) }}" class="text-orange-600 hover:text-orange-800 font-medium text-xs">{{ __('app.edit') }}</a>
                                <form method="POST" action="{{ route('tutors.destroy', $tutor) }}" class="inline" onsubmit="return confirm(@js(__('app.tutors_delete_confirm')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">{{ __('app.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">{{ __('app.tutors_empty') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tutors->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $tutors->links() }}</div>
        @endif
    </div>
</div>
@endsection
