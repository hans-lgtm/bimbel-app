@extends('layouts.app')

@section('title', __('app.manage_cert_bg'))
@section('header', __('app.cert_design_header'))

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">{{ __('app.cert_design_desc') }}</p>
        <a href="{{ route('certificates.index') }}" class="inline-flex items-center px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-xs font-medium shrink-0">
            &larr; {{ __('app.back') }}
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Settings Form -->
        <div class="lg:col-span-5 bg-white rounded-lg border border-slate-200 p-6">
            <form method="POST" action="{{ route('certificates.design.update') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="p-4 rounded-lg border border-slate-200 bg-stone-50/70 space-y-3">
                    <label class="block text-sm font-semibold text-slate-800">{{ __('app.cert_bg_label') }}</label>
                    <p class="text-xs text-slate-500">{{ __('app.cert_bg_hint') }}</p>

                    @if($setting->certificateBgUrl())
                        <label class="inline-flex items-center gap-2 text-xs text-red-600 font-medium cursor-pointer pt-1">
                            <input type="checkbox" name="remove_certificate_bg" value="1" class="rounded border-slate-300 text-red-600">
                            <span>{{ __('app.remove_cert_bg') }}</span>
                        </label>
                    @endif

                    <input type="file" name="certificate_bg" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-stone-100">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('app.cert_text_color') }}</label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="setTextColor('#0F172A')" class="px-2 py-0.5 rounded border border-slate-300 bg-white text-[11px] font-medium text-slate-800 hover:bg-stone-100">{{ __('app.cert_theme_dark') }}</button>
                            <button type="button" onclick="setTextColor('#FFFFFF')" class="px-2 py-0.5 rounded border border-slate-800 bg-slate-900 text-[11px] font-medium text-white hover:bg-slate-800">{{ __('app.cert_theme_light') }}</button>
                        </div>
                    </div>
                    <input type="color" id="cert_color_input" name="certificate_text_color" value="{{ old('certificate_text_color', $setting->certificate_text_color ?? '#0F172A') }}"
                        oninput="updatePreview()"
                        class="w-full h-9 rounded-md border border-slate-300 p-1 bg-white cursor-pointer">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('app.cert_name_size') }}</label>
                        <input type="number" id="cert_size_input" name="certificate_name_size" min="20" max="64"
                            value="{{ old('certificate_name_size', $setting->certificate_name_size ?? 32) }}"
                            oninput="updatePreview()"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('app.cert_top_offset') }}</label>
                        <input type="number" id="cert_offset_input" name="certificate_top_offset" min="0" max="240"
                            value="{{ old('certificate_top_offset', $setting->certificate_top_offset ?? 40) }}"
                            oninput="updatePreview()"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" id="cert_predicate_input" name="certificate_show_predicate" value="1"
                        {{ old('certificate_show_predicate', $setting->certificate_show_predicate ?? true) ? 'checked' : '' }}
                        onchange="updatePreview()"
                        class="rounded border-slate-300 text-slate-900">
                    <span>{{ __('app.cert_show_predicate') }}</span>
                </label>

                <div class="pt-4 border-t border-slate-100">
                    <button type="submit" class="w-full px-5 py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
                        {{ __('app.save_cert_design') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Live Preview -->
        <div class="lg:col-span-7 bg-white rounded-lg border border-slate-200 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('app.cert_live_preview') }} (A4 Landscape)</h2>
                <span class="font-mono text-[11px] text-slate-400">297 × 210 mm</span>
            </div>

            @php
                $bgUrl = $setting->certificateBgUrl();
                $textColor = $setting->certificate_text_color ?? '#0F172A';
                $nameSize = $setting->certificate_name_size ?? 32;
                $topOffset = $setting->certificate_top_offset ?? 40;
                $showPredicate = $setting->certificate_show_predicate ?? true;
            @endphp

            <div class="aspect-[297/210] w-full rounded border border-slate-300 bg-white relative overflow-hidden {{ $bgUrl ? '' : 'p-4' }}">
                @if($bgUrl)
                    <img src="{{ $bgUrl }}" alt="Certificate Background Preview" class="absolute inset-0 w-full h-full object-cover">
                @endif
                <div id="cert-preview-body"
                     class="{{ $bgUrl ? 'relative z-10 px-8 text-center' : 'border-2 border-slate-900 h-full p-6 text-center flex flex-col justify-center' }}"
                     style="{{ $bgUrl ? "padding-top: " . round($topOffset * 0.55) . "px; color: {$textColor};" : "color: {$textColor};" }}">
                    <p class="text-[9px] uppercase tracking-[0.2em] font-bold">{{ $setting->institution_name }}</p>
                    <p class="text-lg font-serif font-bold tracking-wide mt-2 uppercase">{{ __('app.certificate_title') }}</p>
                    <p class="font-mono text-[8px] opacity-75">SERT/{{ now()->format('Y/m') }}/0001</p>
                    <p id="cert-preview-name" class="font-bold mt-3 border-b border-orange-500 inline-block pb-1 px-4 mx-auto"
                       style="font-size: {{ round($nameSize * 0.6) }}px;">
                        Nadia Putri Lestari
                    </p>
                    <p class="text-[10px] mt-2 opacity-90 max-w-md mx-auto">
                        {{ __('app.certificate_body') }} <strong>Intensif Matematika SMA</strong>
                        <span id="cert-preview-predicate" class="{{ $showPredicate ? '' : 'hidden' }}">
                            {{ __('app.with_predicate') }} <strong class="text-orange-600">Sangat Baik</strong>
                        </span>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function setTextColor(hex) {
        document.getElementById('cert_color_input').value = hex;
        updatePreview();
    }
    function updatePreview() {
        const color = document.getElementById('cert_color_input').value;
        const size = parseInt(document.getElementById('cert_size_input').value || 32, 10);
        const offset = parseInt(document.getElementById('cert_offset_input').value || 40, 10);
        const showPred = document.getElementById('cert_predicate_input').checked;

        const body = document.getElementById('cert-preview-body');
        body.style.color = color;
        @if($bgUrl)
            body.style.paddingTop = Math.round(offset * 0.55) + 'px';
        @endif
        document.getElementById('cert-preview-name').style.fontSize = Math.round(size * 0.6) + 'px';
        document.getElementById('cert-preview-predicate').classList.toggle('hidden', !showPred);
    }
</script>
@endsection
