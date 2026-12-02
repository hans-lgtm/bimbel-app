@extends('layouts.app')

@section('title', __('app.nav_students'))
@section('header', __('app.students_header'))

@section('content')
<div class="space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <form method="GET" action="{{ route('students.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('app.search') }}..."
                class="w-64 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
            <select name="status" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 outline-none">
                <option value="">{{ __('app.all_status') }}</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>{{ __('app.active') }}</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>{{ __('app.inactive') }}</option>
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium">{{ __('app.filter') }}</button>
            @if($search || $status)
                <a href="{{ route('students.index') }}" class="text-xs text-slate-500 hover:text-slate-800 px-2">{{ __('app.reset') }}</a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="document.getElementById('import-modal').classList.remove('hidden'); document.getElementById('import-modal').classList.add('flex')"
                class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-sm font-medium transition">
                {{ __('app.import_csv') }}
            </button>
            <a href="{{ route('students.export') }}" class="px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-sm font-medium transition">
                {{ __('app.export_csv') }}
            </a>
            <a href="{{ route('students.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold border-b-2 border-orange-500 transition">
                {{ __('app.add_student') }}
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">{{ __('app.student_number') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.full_name') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.parent_guardian') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.enrolled_classes') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.attendance_rate') }}</th>
                        <th class="px-5 py-3.5">{{ __('app.status') }}</th>
                        <th class="px-5 py-3.5 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($students as $student)
                        @php $pct = $student->attendancePercentage(); @endphp
                        <tr class="hover:bg-stone-50">
                            <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $student->student_number }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('students.show', $student) }}" class="font-semibold text-slate-900 hover:text-orange-600">{{ $student->full_name }}</a>
                                @if($student->user)
                                    <p class="text-[11px] text-slate-500 font-mono">{{ $student->user->email }}</p>
                                @elseif($student->phone)
                                    <p class="text-xs text-slate-500 font-mono">{{ $student->phone }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="text-slate-900">{{ $student->parent_name ?: '-' }}</p>
                                @if($student->parent_phone)
                                    <p class="text-xs text-slate-500 font-mono">{{ $student->parent_phone }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @forelse($student->courseClasses as $class)
                                        <span class="inline-flex px-2 py-0.5 rounded bg-stone-100 border border-slate-200 text-slate-700 text-xs font-medium">{{ $class->name }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400">Belum ada kelas</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold {{ $pct !== null && $pct < 75 ? 'text-orange-600' : 'text-slate-700' }}">
                                {{ $pct !== null ? $pct . '%' : '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold {{ $student->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-stone-100 text-slate-600 border border-slate-200' }}">
                                    {{ $student->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('students.id-card', $student) }}" target="_blank" class="text-orange-600 hover:text-orange-800 font-semibold text-xs">Kartu</a>
                                <a href="{{ route('students.show', $student) }}" class="text-slate-700 hover:text-slate-950 font-medium text-xs">Detail</a>
                                <a href="{{ route('students.edit', $student) }}" class="text-slate-700 hover:text-slate-950 font-medium text-xs">Edit</a>
                                <form method="POST" action="{{ route('students.destroy', $student) }}" class="inline" onsubmit="return confirm('Hapus data siswa ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-800 font-medium text-xs">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Data siswa tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $students->links() }}</div>
        @endif
    </div>
</div>

<!-- CSV Import Modal -->
<div id="import-modal" class="fixed inset-0 z-50 bg-slate-950/50 hidden items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 max-w-md w-full p-6 shadow-xl">
        <h3 class="text-base font-bold text-slate-900">Import Data Siswa (CSV)</h3>
        <p class="text-xs text-slate-500 mt-1">Unggah file CSV dengan kolom <code class="font-mono bg-stone-100 px-1 rounded">full_name</code> (wajib), <code class="font-mono bg-stone-100 px-1 rounded">email</code>, <code class="font-mono bg-stone-100 px-1 rounded">gender</code>, <code class="font-mono bg-stone-100 px-1 rounded">birth_date</code>, <code class="font-mono bg-stone-100 px-1 rounded">phone</code>, <code class="font-mono bg-stone-100 px-1 rounded">parent_name</code>, <code class="font-mono bg-stone-100 px-1 rounded">parent_phone</code>, <code class="font-mono bg-stone-100 px-1 rounded">address</code>.</p>
        <p class="text-[11px] text-orange-700 mt-1.5">{{ __('app.csv_email_optional_note') }}</p>

        <div class="mt-3">
            <a href="{{ route('students.template') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 underline">
                &darr; Unduh Template CSV Contoh
            </a>
        </div>

        <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <input type="file" name="csv_file" accept=".csv,text/csv" required
                    class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-stone-100 file:text-slate-800 hover:file:bg-stone-200">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('import-modal').classList.add('hidden'); document.getElementById('import-modal').classList.remove('flex')"
                    class="px-4 py-2 rounded-md border border-slate-300 text-slate-700 text-xs font-medium">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500">
                    Mulai Import
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
