@extends('layouts.app')

@section('title', __('app.tuitions_create_title'))
@section('header', __('app.tuitions_create_header'))

@section('content')
<div class="max-w-2xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('tuitions.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_student_label') }}</label>
            <select name="student_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">{{ __('app.tuitions_select_student') }}</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                        {{ $student->full_name }} ({{ $student->student_number }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_program_label') }}</label>
            <select name="program_id" id="program_select" onchange="fillProgramFee(this)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="" data-fee="">{{ __('app.tuitions_select_program_opt') }}</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" data-fee="{{ $program->monthly_fee }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>
                        {{ $program->name }} ({{ $program->formattedMonthlyFee() }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_billing_month') }}</label>
                <select name="billing_month" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    @foreach($months as $num => $name)
                        <option value="{{ $num }}" {{ old('billing_month', now()->month) == $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_billing_year') }}</label>
                <input type="number" name="billing_year" value="{{ old('billing_year', now()->year) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_amount_label') }}</label>
                <input type="number" name="amount" id="amount_input" value="{{ old('amount', \App\Support\Currency::defaultMonthlyFee()) }}" min="0" step="{{ \App\Support\Currency::inputStep() }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_due_date_label') }}</label>
                <input type="date" name="due_date" value="{{ old('due_date', now()->format('Y-m-10')) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_status_label') }}</label>
                <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="unpaid" {{ old('status') === 'unpaid' ? 'selected' : '' }}>{{ __('app.unpaid') }}</option>
                    <option value="paid" {{ old('status') === 'paid' ? 'selected' : '' }}>{{ __('app.paid') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_method_if_paid') }}</label>
                <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    @foreach($paymentMethods as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_paid_date_label') }}</label>
                <input type="date" name="paid_at" value="{{ old('paid_at', now()->toDateString()) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.tuitions_notes_label') }}</label>
            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="{{ __('app.optional_placeholder') }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">{{ __('app.tuitions_save_btn') }}</button>
            <a href="{{ route('tuitions.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>

<script>
    function fillProgramFee(select) {
        const fee = select.options[select.selectedIndex].getAttribute('data-fee');
        if (fee) {
            document.getElementById('amount_input').value = fee;
        }
    }
</script>
@endsection
