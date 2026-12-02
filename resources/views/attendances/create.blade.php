@extends('layouts.app')

@section('title', 'Input Absensi & Jurnal')
@section('header', 'Input Absensi & Jurnal Mengajar')

@section('content')
<div class="space-y-6">
    <!-- Class & Date Selector -->
    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form method="GET" action="{{ route('attendances.create') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Pilih Kelas</label>
                <select name="course_class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" {{ ($selectedClass && $selectedClass->id === $class->id) ? 'selected' : '' }}>
                            {{ $class->name }} ({{ $class->program->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Pertemuan</label>
                <input type="date" name="session_date" value="{{ $sessionDate }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">
                    Muat Daftar Siswa
                </button>
            </div>
        </form>
    </div>

    @if($selectedClass)
        @php
            $currentSessionStatus = old('status', $existingSession?->status ?? 'completed');
        @endphp
        <form method="POST" action="{{ route('attendances.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="course_class_id" value="{{ $selectedClass->id }}">
            <input type="hidden" name="session_date" value="{{ $sessionDate }}">

            @if($existingSession)
                <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                    Sesi untuk kelas <strong>{{ $selectedClass->name }}</strong> pada tanggal <strong>{{ \Carbon\Carbon::parse($sessionDate)->format('d/m/Y') }}</strong> sudah ada. Menyimpan formulir ini akan memperbarui data yang sudah ada (mencegah duplikasi).
                </div>
            @endif

            <div class="bg-white rounded-lg border border-slate-200 p-6 space-y-4">
                <h3 class="font-semibold text-slate-900">Jurnal Mengajar — {{ $selectedClass->name }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.session_status_label') }} *</label>
                        <select name="status" id="session-status-select" onchange="toggleSessionStatusFields()" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                            @foreach($sessionStatuses as $statusKey)
                                <option value="{{ $statusKey }}" {{ $currentSessionStatus === $statusKey ? 'selected' : '' }}>
                                    {{ __('app.session_status_' . $statusKey) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="substitute-tutor-field" class="{{ $currentSessionStatus === 'substituted' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.substitute_tutor_label') }} *</label>
                        <select name="substitute_tutor_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                            <option value="">{{ __('app.select_substitute_tutor') }}</option>
                            @foreach($tutors as $tutor)
                                <option value="{{ $tutor->id }}" {{ old('substitute_tutor_id', $existingSession?->substitute_tutor_id) == $tutor->id ? 'selected' : '' }}>
                                    {{ $tutor->name }} {{ $tutor->specialty ? "({$tutor->specialty})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="rescheduled-to-field" class="{{ $currentSessionStatus === 'rescheduled' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.rescheduled_to_label') }} *</label>
                        <input type="date" name="rescheduled_to" value="{{ old('rescheduled_to', $existingSession?->rescheduled_to?->toDateString()) }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Topik / Materi Pembelajaran (atau Alasan Batal/Reschedule) *</label>
                    <input type="text" name="topic" value="{{ old('topic', $existingSession?->topic) }}" required
                        placeholder="Contoh: Persamaan Kuadrat / Tutor berhalangan hadir"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Jurnal / Keterangan Tambahan</label>
                    <textarea name="journal_notes" rows="2" placeholder="Catatan perkembangan siswa, tugas rumah, atau info penggantian jadwal..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">{{ old('journal_notes', $existingSession?->journal_notes) }}</textarea>
                </div>
            </div>

            <div id="attendance-skipped-banner" class="{{ in_array($currentSessionStatus, ['cancelled', 'rescheduled'], true) ? '' : 'hidden' }} rounded-lg bg-stone-100 border border-slate-300 px-5 py-4 text-sm text-slate-700">
                {{ __('app.attendance_skipped_notice') }}
            </div>

            <div id="attendance-table-card" class="{{ in_array($currentSessionStatus, ['cancelled', 'rescheduled'], true) ? 'hidden' : '' }} bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">Daftar Kehadiran Siswa ({{ $students->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3">NIS</th>
                                <th class="px-5 py-3">Nama Siswa</th>
                                <th class="px-5 py-3">Status Kehadiran</th>
                                <th class="px-5 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($students as $student)
                                @php
                                    $currentRecord = $existingAttendances->get($student->id);
                                    $currentStatus = old("attendances.{$student->id}.status", $currentRecord?->status ?? 'present');
                                    $currentNotes = old("attendances.{$student->id}.notes", $currentRecord?->notes ?? '');
                                @endphp
                                <tr class="hover:bg-stone-50">
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $student->student_number }}</td>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $student->full_name }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-3">
                                            @foreach($statusLabels as $key => $label)
                                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                    <input type="radio" name="attendances[{{ $student->id }}][status]" value="{{ $key }}"
                                                        {{ $currentStatus === $key ? 'checked' : '' }}
                                                        class="text-slate-900 focus:ring-slate-900">
                                                    <span class="text-xs font-medium text-slate-700">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <input type="text" name="attendances[{{ $student->id }}][notes]" value="{{ $currentNotes }}"
                                            placeholder="Opsional..."
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-slate-900 outline-none">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada siswa aktif yang terdaftar di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-md bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold transition">
                    Simpan Absensi &amp; Jurnal
                </button>
                <a href="{{ route('attendances.index') }}" class="px-4 py-2.5 rounded-md border border-slate-300 bg-white text-slate-700 hover:bg-stone-50 text-sm font-medium">Batal</a>
            </div>
        </form>

        <script>
            function toggleSessionStatusFields() {
                const status = document.getElementById('session-status-select').value;
                document.getElementById('substitute-tutor-field').classList.toggle('hidden', status !== 'substituted');
                document.getElementById('rescheduled-to-field').classList.toggle('hidden', status !== 'rescheduled');

                const unheld = (status === 'cancelled' || status === 'rescheduled');
                document.getElementById('attendance-skipped-banner').classList.toggle('hidden', !unheld);
                document.getElementById('attendance-table-card').classList.toggle('hidden', unheld);
            }
        </script>
    @endif
</div>
@endsection
