@extends('layouts.app')

@section('title', 'Kelas & Jadwal')
@section('header', 'Manajemen Kelas & Jadwal')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">Daftar batch kelas, jadwal pertemuan, ruang belajar, dan tutor pengampu.</p>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('classes.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">
                + Tambah Kelas
            </a>
        @endif
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Nama Kelas</th>
                        <th class="px-5 py-3.5">Program</th>
                        <th class="px-5 py-3.5">Tutor</th>
                        <th class="px-5 py-3.5">Jadwal &amp; Ruang</th>
                        <th class="px-5 py-3.5">Siswa</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($classes as $class)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">
                                <a href="{{ route('classes.show', $class) }}" class="hover:text-orange-600">{{ $class->name }}</a>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $class->program->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $class->tutor?->name ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <p class="text-slate-900 font-medium">{{ $class->schedule_days }}</p>
                                <p class="text-xs text-slate-500">{{ $class->scheduleTimeRange() }} • {{ $class->room ?: 'Ruang Umum' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $class->students_count }} / {{ $class->capacity }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $class->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $class->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('attendances.create', ['course_class_id' => $class->id]) }}" class="text-emerald-600 hover:text-emerald-800 font-medium text-xs">Absen</a>
                                <a href="{{ route('classes.show', $class) }}" class="text-slate-600 hover:text-slate-900 font-medium text-xs">Detail</a>
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('classes.edit', $class) }}" class="text-orange-600 hover:text-orange-800 font-medium text-xs">Edit</a>
                                    <form method="POST" action="{{ route('classes.destroy', $class) }}" class="inline" onsubmit="return confirm('Hapus kelas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada kelas terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($classes->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $classes->links() }}</div>
        @endif
    </div>
</div>
@endsection
