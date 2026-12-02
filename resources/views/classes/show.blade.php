@extends('layouts.app')

@section('title', $courseClass->name)
@section('header', 'Detail Kelas')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-xs font-semibold uppercase tracking-wide text-orange-600">{{ $courseClass->program->name }}</span>
            <h2 class="text-xl font-bold text-slate-900 mt-0.5">{{ $courseClass->name }}</h2>
            <p class="text-sm text-slate-600 mt-1">
                Jadwal: {{ $courseClass->schedule_days }} ({{ $courseClass->scheduleTimeRange() }}) •
                Ruang: {{ $courseClass->room ?: 'Umum' }} •
                Tutor: {{ $courseClass->tutor?->name ?? 'Belum ditentukan' }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('attendances.create', ['course_class_id' => $courseClass->id]) }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                + Catat Absensi
            </a>
            <a href="{{ route('classes.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Kembali</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Enrolled Students -->
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">Daftar Siswa Terdaftar ({{ $courseClass->students->count() }}/{{ $courseClass->capacity }})</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($courseClass->students as $student)
                    <div class="px-5 py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $student->full_name }}</p>
                            <p class="text-xs text-slate-500 font-mono">{{ $student->student_number }}</p>
                        </div>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('students.show', $student) }}" class="text-xs text-orange-600 hover:text-orange-800 font-medium">Profil</a>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada siswa yang didaftarkan ke kelas ini.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent Teaching Sessions -->
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Riwayat Jurnal Pertemuan</h3>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($courseClass->teachingSessions as $session)
                    <a href="{{ route('attendances.show', $session) }}" class="block px-5 py-3.5 hover:bg-slate-50">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-medium text-slate-900">{{ $session->topic }}</p>
                            <span class="text-xs text-slate-500">{{ $session->session_date->format('d/m/Y') }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">{{ $session->attendances_count }} siswa tercatat</p>
                    </a>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada sesi pertemuan tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
