@extends('layouts.app')

@section('title', 'Absensi & Jurnal')
@section('header', 'Absensi Siswa & Jurnal Mengajar')

@section('content')
<div class="space-y-6">
    <!-- Quick Start Attendance -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
        <h2 class="text-sm font-semibold text-slate-900 mb-3">Buka / Input Absensi Pertemuan</h2>
        <form method="GET" action="{{ route('attendances.create') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <select name="course_class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->program->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <input type="date" name="session_date" value="{{ now()->toDateString() }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <button type="submit" class="w-full sm:w-auto px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">
                    Buka Form Absensi
                </button>
            </div>
        </form>
    </div>

    <!-- Session History -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Riwayat Jurnal Pertemuan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Topik / Materi</th>
                        <th class="px-5 py-3.5">Tutor Pengajar</th>
                        <th class="px-5 py-3.5">{{ __('app.status') }}</th>
                        <th class="px-5 py-3.5">Kehadiran</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sessions as $session)
                        @php
                            $statusBadge = match ($session->status) {
                                'substituted' => 'bg-orange-50 text-orange-700 border border-orange-200',
                                'cancelled' => 'bg-red-50 text-red-700 border border-red-200',
                                'rescheduled' => 'bg-amber-50 text-amber-700 border border-amber-200',
                                default => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 font-mono text-xs">{{ $session->session_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $session->courseClass->name }}</p>
                                <p class="text-xs text-slate-500">{{ $session->courseClass->program->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-800">
                                <p>{{ $session->topic }}</p>
                                @if($session->status === 'rescheduled' && $session->rescheduled_to)
                                    <p class="text-[11px] text-amber-700 font-mono">&rarr; {{ $session->rescheduled_to->format('d/m/Y') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                @if($session->status === 'substituted' && $session->substituteTutor)
                                    <p class="font-semibold text-slate-900">{{ $session->substituteTutor->name }}</p>
                                    <p class="text-[11px] text-slate-400">Menggantikan: {{ $session->tutor?->name ?? '-' }}</p>
                                @else
                                    {{ $session->tutor?->name ?? '-' }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-semibold {{ $statusBadge }}">
                                    {{ $session->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($session->isBillableForHonor())
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                                        {{ $session->present_count }} / {{ $session->attendances_count }} Hadir
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('attendances.show', $session) }}" class="text-slate-600 hover:text-slate-900 font-medium text-xs">Detail</a>
                                <a href="{{ route('attendances.create', ['course_class_id' => $session->course_class_id, 'session_date' => $session->session_date->toDateString()]) }}" class="text-orange-600 hover:text-orange-800 font-medium text-xs">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada catatan sesi pertemuan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $sessions->links() }}</div>
        @endif
    </div>
</div>
@endsection
