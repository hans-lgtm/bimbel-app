<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('app.receipt_page_title') }} - {{ $tuition->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 px-4 font-sans text-slate-800">
    <div class="max-w-2xl mx-auto mb-4 flex justify-between items-center no-print">
        <a href="{{ route('tuitions.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; {{ __('app.back') }}</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500">
            {{ __('app.print') }}
        </button>
    </div>

    <div class="max-w-2xl mx-auto bg-white border border-slate-300 rounded-xl p-8 shadow-sm">
        <!-- Header -->
        <div class="flex justify-between items-start border-b-2 border-slate-800 pb-5 mb-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ $institution->institution_name }}</h1>
                <p class="text-xs text-slate-600 mt-1">{{ $institution->address }}</p>
                <p class="text-xs text-slate-600">{{ __('app.receipt_phone_prefix') }}: {{ $institution->phone }} • {{ __('app.receipt_email_prefix') }}: {{ $institution->email }}</p>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 rounded bg-slate-900 text-white text-xs font-bold tracking-wider uppercase">{{ __('app.receipt_title') }}</span>
                <p class="font-mono text-xs text-slate-700 mt-2">{{ $tuition->invoice_number }}</p>
            </div>
        </div>

        <!-- Details -->
        <div class="grid grid-cols-2 gap-4 text-sm mb-6">
            <div>
                <p class="text-xs text-slate-500">{{ __('app.received_from') }}:</p>
                <p class="font-bold text-slate-900 text-base">{{ $tuition->student->full_name }}</p>
                <p class="font-mono text-xs text-slate-600">{{ __('app.student_number') }}: {{ $tuition->student->student_number }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">{{ __('app.payment_date') }}:</p>
                <p class="font-semibold text-slate-900">{{ $tuition->paid_at ? $tuition->paid_at->format('d F Y') : now()->format('d F Y') }}</p>
                <p class="text-xs text-slate-600">{{ __('app.payment_method') }}: {{ $tuition->paymentMethodLabel() }}</p>
            </div>
        </div>

        <table class="w-full text-sm border border-slate-200 mb-6">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-2.5 text-left">{{ __('app.payment_description') }}</th>
                    <th class="px-4 py-2.5 text-left">{{ __('app.period') }}</th>
                    <th class="px-4 py-2.5 text-right">{{ __('app.amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="px-4 py-3 font-medium text-slate-900">
                        SPP — {{ $tuition->program?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-slate-700">{{ $tuition->periodLabel() }}</td>
                    <td class="px-4 py-3 text-right font-bold text-slate-900">{{ $tuition->formattedAmount() }}</td>
                </tr>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200">
                <tr>
                    <td colspan="2" class="px-4 py-3 text-right font-bold text-slate-800">{{ __('app.total_paid') }}</td>
                    <td class="px-4 py-3 text-right font-bold text-lg text-emerald-700">{{ $tuition->formattedAmount() }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="flex justify-between items-end pt-4">
            <div class="border-2 border-emerald-600 text-emerald-700 px-4 py-1.5 rounded-lg font-bold text-sm tracking-widest uppercase transform -rotate-3">
                {{ __('app.paid') }}
            </div>
            <div class="text-center text-xs text-slate-700">
                <p>{{ $institution->city ?: config('bimbel.city') }}, {{ ($tuition->paid_at ?? now())->format('d F Y') }}</p>
                <p class="mt-12 font-semibold border-t border-slate-400 pt-1 px-6">
                    {{ $tuition->recorder?->name ?? __('app.receipt_admin_fallback') }}
                </p>
            </div>
        </div>
    </div>
</body>
</html>
