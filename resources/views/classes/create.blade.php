@extends('layouts.app')

@section('title', 'Tambah Kelas')
@section('header', 'Tambah Kelas / Batch Baru')

@section('content')
<div class="max-w-2xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('classes.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Program Kursus *</label>
            <select name="program_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">-- Pilih Program --</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>
                        {{ $program->name }} ({{ $program->formattedMonthlyFee() }}/bln)
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kelas / Batch *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Matematika SMA - Batch A"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tutor Pengajar</label>
                <select name="tutor_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">-- Pilih Tutor --</option>
                    @foreach($tutors as $tutor)
                        <option value="{{ $tutor->id }}" {{ old('tutor_id') == $tutor->id ? 'selected' : '' }}>
                            {{ $tutor->name }} {{ $tutor->specialty ? "({$tutor->specialty})" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Hari Jadwal *</label>
            <input type="text" name="schedule_days" value="{{ old('schedule_days') }}" required placeholder="Contoh: Senin, Rabu, Jumat"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jam Mulai *</label>
                <input type="time" name="start_time" value="{{ old('start_time', '15:30') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jam Selesai *</label>
                <input type="time" name="end_time" value="{{ old('end_time', '17:00') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Ruangan</label>
                <input type="text" name="room" value="{{ old('room') }}" placeholder="Contoh: Ruang 101"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kapasitas Siswa *</label>
                <input type="number" name="capacity" value="{{ old('capacity', 15) }}" min="1" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>Kelas Aktif</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">Simpan Kelas</button>
            <a href="{{ route('classes.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
