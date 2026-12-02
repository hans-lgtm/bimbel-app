<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('app.id_card_title') }} - {{ $student->student_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-stone-100 py-10 px-4 font-sans text-slate-800">
    <div class="max-w-md mx-auto mb-4 flex flex-wrap justify-between items-center gap-2 no-print">
        <a href="{{ route('students.show', $student) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; {{ __('app.back') }}</a>
        <div class="flex items-center gap-2">
            @if($student->photoUrl())
                @if($blankPhoto)
                    <a href="{{ route('students.id-card', $student) }}" class="px-3 py-2 rounded-md border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-stone-50">
                        {{ __('app.toggle_uploaded_photo') }}
                    </a>
                @else
                    <a href="{{ route('students.id-card', [$student, 'blank_photo' => 1]) }}" class="px-3 py-2 rounded-md border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-stone-50">
                        {{ __('app.toggle_blank_photo') }}
                    </a>
                @endif
            @endif
            <button onclick="window.print()" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500">
                {{ __('app.print_id_card') }}
            </button>
        </div>
    </div>

    <!-- Card Container -->
    <div class="max-w-md mx-auto bg-white rounded-xl overflow-hidden shadow-sm border border-slate-300">
        <!-- Card Header -->
        <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between border-b-4 border-orange-500">
            <div>
                <p class="text-[10px] uppercase tracking-widest text-orange-400 font-bold">{{ __('app.id_card_title') }}</p>
                <h1 class="text-base font-bold tracking-tight">{{ $institution->institution_name }}</h1>
            </div>
            @if($institution->logoUrl())
                <div class="w-9 h-9 rounded-md bg-white p-1 flex items-center justify-center shrink-0 overflow-hidden">
                    <img src="{{ $institution->logoUrl() }}" alt="{{ $institution->institution_name }}" class="max-w-full max-h-full object-contain">
                </div>
            @else
                <div class="w-9 h-9 rounded-md bg-white/10 border border-white/20 flex items-center justify-center font-bold text-xs">
                    {{ $institution->monogram() }}
                </div>
            @endif
        </div>

        <!-- Card Body -->
        <div class="p-6 flex gap-5 items-center">
            @if($student->photoUrl() && ! $blankPhoto)
                <div class="w-24 h-32 rounded-lg overflow-hidden border border-slate-300 shrink-0 bg-stone-100">
                    <img src="{{ $student->photoUrl() }}" alt="{{ $student->full_name }}" class="w-full h-full object-cover">
                </div>
            @else
                <!-- 3x4 Physical Photo Paste Slot -->
                <div class="w-24 h-32 rounded-lg border-2 border-dashed border-slate-400 bg-stone-50 flex flex-col items-center justify-center shrink-0 text-center p-2">
                    <svg class="w-6 h-6 text-slate-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="text-[10px] font-semibold text-slate-500 leading-tight">{{ __('app.photo_paste_guide') }}</span>
                </div>
            @endif

            <div class="min-w-0 space-y-1.5 text-xs">
                <div>
                    <p class="text-slate-400 text-[10px] uppercase">{{ __('app.student_number') }}</p>
                    <p class="font-mono font-bold text-orange-700 text-sm">{{ $student->student_number }}</p>
                </div>
                <div>
                    <p class="text-slate-400 text-[10px] uppercase">{{ __('app.full_name') }}</p>
                    <p class="font-bold text-slate-900 text-sm truncate">{{ $student->full_name }}</p>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div>
                        <p class="text-slate-400 text-[10px] uppercase">{{ __('app.birth_date') }}</p>
                        <p class="font-medium text-slate-700">{{ $student->birth_date?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-slate-400 text-[10px] uppercase">{{ __('app.joined_date') }}</p>
                        <p class="font-medium text-slate-700">{{ $student->joined_at?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                </div>
                @if($student->user)
                    <div class="pt-1">
                        <p class="text-slate-400 text-[10px] uppercase">Portal Login</p>
                        <p class="font-mono text-[11px] text-slate-700 truncate">{{ $student->user->email }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Program & Footer -->
        <div class="px-6 py-3 bg-stone-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-600">
            <span class="truncate">
                {{ __('app.program_label') }}:
                <strong class="text-slate-900">
                    {{ $student->courseClasses->pluck('program.name')->unique()->implode(', ') ?: '-' }}
                </strong>
            </span>
            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold shrink-0 uppercase">
                {{ $student->is_active ? __('app.active') : __('app.inactive') }}
            </span>
        </div>
    </div>
</body>
</html>
