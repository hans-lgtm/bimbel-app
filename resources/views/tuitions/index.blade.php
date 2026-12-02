@extends('layouts.app')

@section('title', 'Tagihan SPP')
@section('header', 'Manajemen Tagihan & Pembayaran SPP')

@section('content')
<div class="space-y-5">
    <!-- Action & Bulk Generate Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <form method="GET" action="{{ route('tuitions.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari siswa / no. invoice..."
                class="w-52 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">Semua Status</option>
                <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Belum Lunas</option>
                <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Lunas</option>
            </select>
            <select name="month" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">Semua Bulan</option>
                @foreach($months as $num => $name)
                    <option value="{{ $num }}" {{ (string)$month === (string)$num ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">Filter</button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('tuitions.generate') }}" class="flex items-center gap-1.5 bg-white border border-slate-200 rounded-lg p-1">
                @csrf
                <select name="billing_month" class="rounded border-0 text-xs font-medium text-slate-700 focus:ring-0 py-1 px-2">
                    @foreach($months as $num => $name)
                        <option value="{{ $num }}" {{ now()->month === $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                <input type="number" name="billing_year" value="{{ now()->year }}" class="w-16 rounded border-0 text-xs font-medium text-slate-700 py-1 px-1">
                <button type="submit" class="px-3 py-1.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                    Generate SPP Massal
                </button>
            </form>

            <a href="{{ route('tuitions.export', request()->only(['status', 'month', 'year'])) }}" class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-sm font-medium transition">
                Export CSV
            </a>

            <a href="{{ route('tuitions.create') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
                + Buat Tagihan
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">No. Invoice</th>
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">Program &amp; Periode</th>
                        <th class="px-5 py-3.5">Nominal</th>
                        <th class="px-5 py-3.5">Jatuh Tempo</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tuitions as $tuition)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $tuition->invoice_number }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $tuition->student->full_name }}</p>
                                <p class="text-xs text-slate-500 font-mono">{{ $tuition->student->student_number }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-slate-900 font-medium">{{ $tuition->periodLabel() }}</p>
                                <p class="text-xs text-slate-500">{{ $tuition->program?->name ?? 'Umum' }}</p>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $tuition->formattedAmount() }}</td>
                            <td class="px-5 py-3.5 text-xs {{ $tuition->isOverdue() ? 'text-red-600 font-semibold' : 'text-slate-600' }}">
                                {{ $tuition->due_date->format('d/m/Y') }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if($tuition->status === 'paid')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Lunas</span>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $tuition->paymentMethodLabel() }} • {{ $tuition->paid_at?->format('d/m/Y') }}</p>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">Belum Lunas</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                @if($tuition->status === 'unpaid')
                                    <button type="button" onclick="openPayModal({{ $tuition->id }}, '{{ $tuition->invoice_number }}', '{{ $tuition->student->full_name }}')"
                                        class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                        Bayar
                                    </button>
                                @else
                                    <a href="{{ route('tuitions.receipt', $tuition) }}" target="_blank" class="text-orange-600 hover:text-orange-800 font-semibold text-xs">
                                        Cetak Kwitansi
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('tuitions.destroy', $tuition) }}" class="inline" onsubmit="return confirm('Hapus tagihan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada data tagihan SPP.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($tuitions->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $tuitions->links() }}</div>
        @endif
    </div>
</div>

<!-- Mark Paid Modal -->
<div id="pay-modal" class="fixed inset-0 z-50 bg-slate-900/50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <h3 class="text-lg font-bold text-slate-900">Catat Pembayaran SPP</h3>
        <p id="pay-modal-subtitle" class="text-xs text-slate-500 mt-1"></p>

        <form id="pay-modal-form" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Metode Pembayaran *</label>
                <select name="payment_method" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($paymentMethods as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Bayar *</label>
                <input type="date" name="paid_at" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Opsional..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closePayModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Konfirmasi Lunas</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openPayModal(id, invoice, studentName) {
        const modal = document.getElementById('pay-modal');
        document.getElementById('pay-modal-subtitle').textContent = invoice + ' — ' + studentName;
        document.getElementById('pay-modal-form').action = '/tuitions/' + id + '/mark-paid';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    function closePayModal() {
        const modal = document.getElementById('pay-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection
