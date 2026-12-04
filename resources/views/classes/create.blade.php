@extends('layouts.app')

@section('title', __('app.class_create_title'))
@section('header', __('app.class_create_header'))

@section('content')
<div class="max-w-2xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('classes.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_program_label') }}</label>
                <select name="program_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">{{ __('app.class_choose_program') }}</option>
                    @foreach($programs as $program)
                        <option value="{{ $program->id }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>
                            {{ $program->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_tutor_label') }}</label>
                <select name="tutor_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">{{ __('app.class_choose_tutor') }}</option>
                    @foreach($tutors as $tutor)
                        <option value="{{ $tutor->id }}" {{ old('tutor_id') == $tutor->id ? 'selected' : '' }}>
                            {{ $tutor->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_name_label') }}</label>
            <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('app.class_name_placeholder') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_days_label') }}</label>
            <input type="text" name="schedule_days" value="{{ old('schedule_days') }}" placeholder="{{ __('app.class_days_placeholder') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_start_time') }}</label>
                <input type="time" name="start_time" value="{{ old('start_time', '15:30') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_end_time') }}</label>
                <input type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_capacity_label') }}</label>
                <input type="number" name="capacity" value="{{ old('capacity', 15) }}" min="1" max="100" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.class_room_label') }}</label>
            <input type="text" name="room" value="{{ old('room') }}" placeholder="{{ __('app.class_room_placeholder') }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>{{ __('app.class_active_label') }}</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">
                {{ __('app.save_class') }}
            </button>
            <a href="{{ route('classes.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">
                {{ __('app.cancel') }}
            </a>
        </div>
    </form>
</div>
@endsection
