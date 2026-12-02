@extends('layouts.app')

@section('title', 'Edit Kelas')
@section('header', 'Edit Kelas / Batch')

@section('content')
<div class="max-w-2xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('classes.update', $courseClass) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Program Kursus *</label>
            <select name="program_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ old('program_id', $courseClass->program_id) == $program->id ? 'selected' : '' }}>
                        {{ $program->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kelas / Batch *</label>
                <input type="text" name="name" value="{{ old('name', $courseClass->name) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tutor Pengajar</label>
                <select name="tutor_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">-- Pilih Tutor --</option>
                    @foreach($tutors as $tutor)
                        <option value="{{ $tutor->id }}" {{ old('tutor_id', $courseClass->tutor_id) == $tutor->id ? 'selected' : '' }}>
                            {{ $tutor->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Hari Jadwal *</label>
            <input type="text" name="schedule_days" value="{{ old('schedule_days', $courseClass->schedule_days) }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jam Mulai *</label>
                <input type="time" name="start_time" value="{{ old('start_time', substr((string) $courseClass->start_time, 0, 5)) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jam Selesai *</label>
                <input type="time" name="end_time" value="{{ old('end_time', substr((string) $courseClass->end_time, 0, 5)) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Ruangan</label>
                <input type="text" name="room" value="{{ old('room', $courseClass->room) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kapasitas Siswa *</label>
                <input type="number" name="capacity" value="{{ old('capacity', $courseClass->capacity) }}" min="1" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $courseClass->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>Kelas Aktif</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">Perbarui Kelas</button>
            <a href="{{ route('classes.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
