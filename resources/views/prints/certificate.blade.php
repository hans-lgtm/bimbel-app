<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('app.certificate_title') }} - {{ $certificate->certificate_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-stone-200 py-8 px-4 font-sans text-slate-900">
    <div class="max-w-4xl mx-auto mb-4 flex justify-between items-center no-print">
        <a href="{{ route('certificates.index') }}" class="text-sm text-slate-700 hover:text-slate-900">&larr; {{ __('app.back') }}</a>
        <div class="flex items-center gap-2">
            @if(auth()->user()?->isAdmin())
                <a href="{{ route('certificates.design') }}" class="px-3 py-2 rounded-md border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-stone-50">
                    {{ __('app.manage_cert_bg') }}
                </a>
            @endif
            <button onclick="window.print()" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500">
                {{ __('app.print') }}
            </button>
        </div>
    </div>

    @php
        $bgUrl = $institution->certificateBgUrl();
        $textColor = $institution->certificate_text_color ?: '#0F172A';
        $nameSize = $institution->certificate_name_size ?: 32;
        $topOffset = $institution->certificate_top_offset ?? 40;
        $showPredicate = $institution->certificate_show_predicate ?? true;
    @endphp

    <div class="max-w-4xl mx-auto bg-white shadow-sm border border-slate-300 relative overflow-hidden {{ $bgUrl ? 'min-h-[186mm] flex flex-col justify-center' : 'p-6' }}">
        @if($bgUrl)
            <img src="{{ $bgUrl }}" alt="Certificate Background" class="absolute inset-0 w-full h-full object-cover pointer-events-none select-none">
        @endif

        <div class="{{ $bgUrl ? 'relative z-10 px-14 pb-12 text-center' : 'border-4 border-slate-900 p-10 text-center relative' }}"
             style="{{ $bgUrl ? "padding-top: {$topOffset}px; color: {$textColor};" : "color: {$textColor};" }}">
            @if(! $bgUrl)
                <div class="w-16 h-1 bg-orange-600 mx-auto mb-4"></div>
            @endif
            <p class="text-xs uppercase tracking-[0.25em] font-bold">{{ $institution->institution_name }}</p>
            @if($institution->address)
                <p class="text-[11px] opacity-75 mt-1">{{ $institution->address }}</p>
            @endif

            <h1 class="text-4xl font-serif font-bold tracking-wide mt-7 uppercase">{{ __('app.certificate_title') }}</h1>
            <p class="font-mono text-xs opacity-75 mt-2">{{ __('app.certificate_number') }}: {{ $certificate->certificate_number }}</p>

            <p class="text-sm opacity-85 mt-7">{{ __('app.awarded_to') }}</p>
            <h2 class="font-bold mt-2 border-b-2 border-orange-500 inline-block pb-2 px-8" style="font-size: {{ $nameSize }}px; line-height: 1.2;">
                {{ $certificate->student->full_name }}
            </h2>
            <p class="font-mono text-xs opacity-75 mt-2">{{ __('app.student_number') }}: {{ $certificate->student->student_number }}</p>

            <p class="text-sm max-w-2xl mx-auto mt-6 leading-relaxed opacity-90">
                {{ __('app.certificate_body') }}
                <strong class="font-bold">{{ $certificate->program->name }}</strong>@if($showPredicate)
                {{ __('app.with_predicate') }} <strong class="font-bold text-orange-700">{{ $certificate->predicate }}</strong>@endif.
            </p>

            @if($certificate->notes)
                <p class="text-xs opacity-75 italic mt-3">"{{ $certificate->notes }}"</p>
            @endif

            <div class="mt-12 flex justify-between items-end px-10 text-xs">
                <div class="text-left">
                    <p class="opacity-70">{{ __('app.issued_on') }}:</p>
                    <p class="font-semibold">{{ $certificate->issued_date->format('d F Y') }}</p>
                </div>
                <div class="text-center">
                    <p>{{ $institution->city ?: config('bimbel.city') }}, {{ $certificate->issued_date->format('d F Y') }}</p>
                    <p class="opacity-75">{{ __('app.director') }},</p>
                    <p class="mt-14 font-bold border-t border-current/40 pt-1 px-6">
                        {{ $institution->director_name ?: config('bimbel.director_name') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
