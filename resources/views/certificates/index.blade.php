@extends('layouts.app')

@section('title', 'Sertifikat Kelulusan')
@section('header', 'Manajemen Sertifikat Kelulusan')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">Terbitkan dan cetak sertifikat kelulusan resmi untuk siswa yang telah menyelesaikan program.</p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('certificates.design') }}" class="inline-flex items-center justify-center px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-sm font-medium transition">
                {{ __('app.manage_cert_bg') }}
            </a>
            <a href="{{ route('certificates.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold transition">
                + Terbitkan Sertifikat
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">No. Sertifikat</th>
                        <th class="px-5 py-3.5">Nama Siswa</th>
                        <th class="px-5 py-3.5">Program</th>
                        <th class="px-5 py-3.5">Predikat</th>
                        <th class="px-5 py-3.5">Tanggal Terbit</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($certificates as $certificate)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $certificate->certificate_number }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $certificate->student->full_name }}</td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $certificate->program->name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-slate-800 border border-slate-200">{{ $certificate->predicate }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $certificate->issued_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('certificates.print', $certificate) }}" target="_blank" class="text-emerald-600 hover:text-emerald-800 font-semibold text-xs">Cetak Sertifikat</a>
                                <form method="POST" action="{{ route('certificates.destroy', $certificate) }}" class="inline" onsubmit="return confirm('Hapus data sertifikat ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada sertifikat diterbitkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($certificates->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $certificates->links() }}</div>
        @endif
    </div>
</div>
@endsection
