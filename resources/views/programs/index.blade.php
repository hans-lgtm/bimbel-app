@extends('layouts.app')

@section('title', 'Program Kursus')
@section('header', 'Manajemen Program Kursus')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">Kelola daftar program bimbingan belajar dan tarif SPP default.</p>
        <a href="{{ route('programs.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">
            + Tambah Program
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Program</th>
                        <th class="px-5 py-3.5">SPP Bulanan</th>
                        <th class="px-5 py-3.5">Durasi</th>
                        <th class="px-5 py-3.5">Kelas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($programs as $program)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $program->code }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $program->name }}</p>
                                @if($program->description)
                                    <p class="text-xs text-slate-500 line-clamp-1">{{ $program->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-900">{{ $program->formattedMonthlyFee() }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $program->duration_months }} bulan</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $program->course_classes_count }} kelas</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $program->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $program->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('programs.edit', $program) }}" class="text-orange-600 hover:text-orange-800 font-medium text-xs">Edit</a>
                                <form method="POST" action="{{ route('programs.destroy', $program) }}" class="inline" onsubmit="return confirm('Hapus program ini? Semua kelas terkait juga akan terhapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada program kursus.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($programs->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $programs->links() }}</div>
        @endif
    </div>
</div>
@endsection
