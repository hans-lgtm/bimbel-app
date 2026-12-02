@extends('layouts.app')

@section('title', $student->full_name)
@section('header', 'Profil Siswa')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-900 text-white">{{ $student->student_number }}</span>
                <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold {{ $student->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-stone-100 text-slate-600' }}">
                    {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
                @php $pct = $student->attendancePercentage(); @endphp
                <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-mono font-semibold bg-orange-50 text-orange-700 border border-orange-200">
                    Kehadiran: {{ $pct !== null ? $pct . '%' : '-' }}
                </span>
            </div>
            <h2 class="text-xl font-bold text-slate-900 mt-1">{{ $student->full_name }}</h2>
            <p class="text-sm text-slate-600 mt-1">
                Wali: {{ $student->parent_name ?: '-' }} ({{ $student->parent_phone ?: '-' }}) • Alamat: {{ $student->address ?: '-' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('students.id-card', $student) }}" target="_blank" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                Cetak Kartu Siswa
            </a>
            <a href="{{ route('students.edit', $student) }}" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold">
                Edit Profil
            </a>
            <a href="{{ route('students.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Kembali</a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('app.student_portal_account') }}</h3>
            @if($student->user)
                <p class="text-sm font-mono font-semibold text-slate-900 mt-1">{{ $student->user->email }}</p>
            @else
                <p class="text-sm text-slate-500 mt-1">-</p>
            @endif
            <p class="text-xs text-slate-500 mt-0.5">{{ __('app.student_default_password_note', ['domain' => config('bimbel.student_email_domain', 'student.local')]) }}</p>
        </div>
        <form method="POST" action="{{ route('students.reset-password', $student) }}" onsubmit="return confirm('Reset kata sandi akun siswa ini ke NIS ({{ $student->student_number }})?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="px-4 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-800 text-xs font-semibold transition">
                {{ __('app.reset_password_to_nis') }}
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Kelas yang Diikuti</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($student->courseClasses as $class)
                    <div class="px-5 py-3.5 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $class->name }}</p>
                            <p class="text-xs text-slate-500">{{ $class->program->name }} • {{ $class->schedule_days }} ({{ $class->scheduleTimeRange() }})</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ $class->tutor?->name ?? '-' }}</span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum terdaftar di kelas manapun.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">Riwayat Tagihan SPP</h3>
                <a href="{{ route('tuitions.create') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-800">+ Buat Tagihan</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($student->tuitions as $tuition)
                    <div class="px-5 py-3.5 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $tuition->periodLabel() }} <span class="font-mono text-xs text-slate-500">({{ $tuition->invoice_number }})</span></p>
                            <p class="text-xs text-slate-500">{{ $tuition->formattedAmount() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $tuition->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $tuition->status === 'paid' ? 'Lunas' : 'Belum Lunas' }}
                            </span>
                            @if($tuition->status === 'paid')
                                <a href="{{ route('tuitions.receipt', $tuition) }}" target="_blank" class="text-xs text-orange-600 hover:text-orange-800 font-medium">Kwitansi</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat tagihan SPP.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
