@extends('layouts.app')

@section('title', __('app.students_edit_title'))
@section('header', __('app.students_edit_header'))

@section('content')
<div class="max-w-3xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('students.update', $student) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_nis_label') }}</label>
                <input type="text" name="student_number" value="{{ old('student_number', $student->student_number) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_joined_label') }}</label>
                <input type="date" name="joined_at" value="{{ old('joined_at', $student->joined_at?->toDateString()) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_full_name_label') }}</label>
                <input type="text" name="full_name" value="{{ old('full_name', $student->full_name) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_gender_label') }}</label>
                <select name="gender" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">{{ __('app.choose_option') }}</option>
                    <option value="male" {{ old('gender', $student->gender) === 'male' ? 'selected' : '' }}>{{ __('app.gender_male') }}</option>
                    <option value="female" {{ old('gender', $student->gender) === 'female' ? 'selected' : '' }}>{{ __('app.gender_female') }}</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_birth_date_label') }}</label>
                <input type="date" name="birth_date" value="{{ old('birth_date', $student->birth_date?->toDateString()) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_phone_label') }}</label>
                <input type="text" name="phone" value="{{ old('phone', $student->phone) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_parent_name_label') }}</label>
                <input type="text" name="parent_name" value="{{ old('parent_name', $student->parent_name) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_parent_phone_label') }}</label>
                <input type="text" name="parent_phone" value="{{ old('parent_phone', $student->parent_phone) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_address_label') }}</label>
            <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">{{ old('address', $student->address) }}</textarea>
        </div>

        <div class="p-4 rounded-lg border border-slate-200 bg-stone-50/70 space-y-3">
            <label class="block text-sm font-medium text-slate-700">{{ __('app.student_photo') }}</label>
            @if($student->photoUrl())
                <div class="flex items-center gap-4">
                    <img src="{{ $student->photoUrl() }}" alt="{{ $student->full_name }}" class="w-16 h-20 object-cover rounded border border-slate-300">
                    <label class="inline-flex items-center gap-2 text-xs text-red-600 font-medium cursor-pointer">
                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300 text-red-600">
                        <span>{{ __('app.remove_photo') }}</span>
                    </label>
                </div>
            @endif
            <input type="file" name="photo" accept="image/jpeg,image/png"
                class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-stone-100">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">{{ __('app.enrolled_classes') }}</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($classes as $class)
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                            {{ in_array($class->id, old('class_ids', $enrolledClassIds)) ? 'checked' : '' }}
                            class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-slate-900">
                        <div class="text-xs">
                            <p class="font-semibold text-slate-900">{{ $class->name }}</p>
                            <p class="text-slate-500">{{ $class->program->name }} • {{ $class->localizedScheduleDays() }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $student->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>{{ __('app.student_active_label') }}</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">{{ __('app.update_student') }}</button>
            <a href="{{ route('students.show', $student) }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
