@extends('layouts.app')

@section('title', __('app.nav_institution_settings'))
@section('header', __('app.institution_settings_header'))

@section('content')
<div class="max-w-3xl space-y-5">
    <p class="text-sm text-slate-600">{{ __('app.institution_settings_desc') }}</p>

    <div class="bg-white rounded-lg border border-slate-200 p-6">
        <form method="POST" action="{{ route('settings.institution.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Logo Upload & Preview -->
            <div class="p-4 rounded-lg border border-slate-200 bg-stone-50/70 space-y-3">
                <label class="block text-sm font-semibold text-slate-800">{{ __('app.institution_logo') }}</label>
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    @if($setting->logoUrl())
                        <div class="w-16 h-16 rounded-md border border-slate-300 bg-white p-1.5 flex items-center justify-center shrink-0 overflow-hidden">
                            <img src="{{ $setting->logoUrl() }}" alt="{{ $setting->institution_name }}" class="max-w-full max-h-full object-contain">
                        </div>
                    @else
                        <div class="w-16 h-16 rounded-md bg-slate-900 text-white flex items-center justify-center font-bold text-lg tracking-wider border-b-4 border-orange-500 shrink-0">
                            {{ $setting->monogram() }}
                        </div>
                    @endif

                    <div class="space-y-2 flex-1">
                        @if($setting->logoUrl())
                            <label class="inline-flex items-center gap-2 text-xs text-red-600 font-medium cursor-pointer">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-red-600">
                                <span>{{ __('app.remove_logo') }}</span>
                            </label>
                        @else
                            <p class="text-xs text-slate-500">{{ __('app.no_custom_logo') }}</p>
                        @endif

                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg,image/*"
                            class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-stone-100">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_name') }} *</label>
                    <input type="text" name="institution_name" value="{{ old('institution_name', $setting->institution_name) }}" required
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_tagline') }}</label>
                    <input type="text" name="institution_tagline" value="{{ old('institution_tagline', $setting->institution_tagline) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_address') }}</label>
                <input type="text" name="address" value="{{ old('address', $setting->address) }}"
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $setting->phone) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_email') }}</label>
                    <input type="email" name="email" value="{{ old('email', $setting->email) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_city') }}</label>
                    <input type="text" name="city" value="{{ old('city', $setting->city) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.institution_director') }}</label>
                    <input type="text" name="director_name" value="{{ old('director_name', $setting->director_name) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
                    {{ __('app.save_settings') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
