@extends('layouts.app')

@section('title', 'Edit Program')
@section('header', 'Edit Program Kursus')

@section('content')
<div class="max-w-2xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('programs.update', $program) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kode Program *</label>
                <input type="text" name="code" value="{{ old('code', $program->code) }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Durasi (Bulan) *</label>
                <input type="number" name="duration_months" value="{{ old('duration_months', $program->duration_months) }}" min="1" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Program *</label>
            <input type="text" name="name" value="{{ old('name', $program->name) }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tarif SPP Bulanan (Rp) *</label>
            <input type="number" name="monthly_fee" value="{{ old('monthly_fee', $program->monthly_fee) }}" min="0" step="1000" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
            <textarea name="description" rows="3"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none">{{ old('description', $program->description) }}</textarea>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $program->is_active) ? 'checked' : '' }} class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>Program Aktif</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">Perbarui Program</button>
            <a href="{{ route('programs.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
