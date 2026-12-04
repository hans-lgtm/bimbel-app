@extends('layouts.app')

@section('title', __('app.tutors_create_title'))
@section('header', __('app.tutors_create_header'))

@section('content')
<div class="max-w-xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('tutors.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_full_name_label') }}</label>
            <input type="text" name="name" value="{{ old('name') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_login_email_label') }}</label>
            <input type="email" name="email" value="{{ old('email') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_password_label') }}</label>
            <input type="password" name="password" required minlength="6"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_phone_label') }}</label>
                <input type="text" name="phone" value="{{ old('phone') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_specialty_label') }}</label>
                <input type="text" name="specialty" value="{{ old('specialty') }}" placeholder="{{ __('app.tutors_specialty_placeholder') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tutors_honor_label') }}</label>
            <input type="number" name="honor_per_session" value="{{ old('honor_per_session', \App\Support\Currency::defaultHonorPerSession()) }}" min="0" step="{{ \App\Support\Currency::inputStep(null, '5000') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>{{ __('app.tutors_active_label') }}</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">{{ __('app.tutors_save_btn') }}</button>
            <a href="{{ route('tutors.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
