@extends('layouts.app')

@section('title', 'Terbitkan Sertifikat')
@section('header', 'Terbitkan Sertifikat Kelulusan')

@section('content')
<div class="max-w-xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('certificates.store') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Sertifikat</label>
            <input type="text" name="certificate_number" value="{{ old('certificate_number', $suggestedNumber) }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Siswa *</label>
            <select name="student_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">-- Pilih Siswa --</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                        {{ $student->full_name }} ({{ $student->student_number }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Program Kursus *</label>
            <select name="program_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">-- Pilih Program --</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>
                        {{ $program->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Terbit *</label>
                <input type="date" name="issued_date" value="{{ old('issued_date', now()->toDateString()) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Predikat Kelulusan *</label>
                <select name="predicate" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="Sangat Baik">Sangat Baik</option>
                    <option value="Memuaskan">Memuaskan</option>
                    <option value="Baik">Baik</option>
                    <option value="Cum Laude">Cum Laude</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
            <textarea name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">{{ old('notes') }}</textarea>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">Terbitkan Sertifikat</button>
            <a href="{{ route('certificates.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
