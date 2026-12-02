@extends('layouts.app')

@section('title', 'Tambah Siswa')
@section('header', 'Pendaftaran Siswa Baru')

@section('content')
<div class="max-w-3xl bg-white rounded-lg border border-slate-200 p-6">
    <form method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Induk Siswa (NIS)</label>
                <input type="text" name="student_number" value="{{ old('student_number', $suggestedNumber) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-slate-900 outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Otomatis dibuat sistem jika dibiarkan kosong.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Bergabung</label>
                <input type="date" name="joined_at" value="{{ old('joined_at', now()->toDateString()) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap Siswa *</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Kelamin</label>
                <select name="gender" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
                    <option value="">-- Pilih --</option>
                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Perempuan</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Lahir</label>
                <input type="date" name="birth_date" value="{{ old('birth_date') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP / WhatsApp Siswa</label>
                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_login_email') }}</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="siswa@email.com"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            <p class="text-[11px] text-slate-500 mt-1">{{ __('app.student_login_email_hint', ['domain' => config('bimbel.student_email_domain', 'student.local')]) }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Orang Tua / Wali</label>
                <input type="text" name="parent_name" value="{{ old('parent_name') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. HP Orang Tua / Wali</label>
                <input type="text" name="parent_phone" value="{{ old('parent_phone') }}" placeholder="0812..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Lengkap</label>
            <textarea name="address" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 outline-none">{{ old('address') }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.student_photo') }}</label>
            <input type="file" name="photo" accept="image/jpeg,image/png"
                class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-stone-100 file:text-slate-800 hover:file:bg-stone-200">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Daftarkan ke Kelas (Pilih satu atau lebih)</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($classes as $class)
                    <label class="flex items-start gap-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="class_ids[]" value="{{ $class->id }}"
                            {{ in_array($class->id, old('class_ids', [])) ? 'checked' : '' }}
                            class="mt-0.5 rounded border-slate-300 text-orange-600 focus:ring-slate-900">
                        <div class="text-xs">
                            <p class="font-semibold text-slate-900">{{ $class->name }}</p>
                            <p class="text-slate-500">{{ $class->program->name }} • {{ $class->schedule_days }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-orange-600 focus:ring-slate-900">
            <span>Status Siswa Aktif</span>
        </label>

        <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white border-b-2 border-orange-500 text-sm font-semibold shadow-xs transition">Simpan Data Siswa</button>
            <a href="{{ route('students.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">Batal</a>
        </div>
    </form>
</div>
@endsection
