@extends('layouts.app')

@section('title', 'Portal Siswa')
@section('header', 'Portal Siswa')

@section('content')
@if(!$student)
    <div class="bg-white rounded-lg border border-slate-200 p-8 text-center text-sm text-slate-600">
        Akun Anda belum terhubung dengan data profil siswa. Silakan hubungi bagian administrasi.
    </div>
@else
    <div class="space-y-6">
        <!-- Student Summary -->
        <div class="bg-white rounded-lg border border-slate-200 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-900 text-white">{{ $student->student_number }}</span>
                <h2 class="text-xl font-bold text-slate-900 mt-2">{{ $student->full_name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">Bergabung sejak {{ $student->joined_at?->format('d F Y') ?? '-' }}</p>
            </div>
            @php $pct = $student->attendancePercentage(); @endphp
            <div class="bg-stone-50 border border-slate-200 rounded-lg px-5 py-3 text-center">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Persentase Kehadiran</p>
                <p class="text-2xl font-bold font-mono text-orange-600 mt-0.5">{{ $pct !== null ? $pct . '%' : '-' }}</p>
            </div>
        </div>

        <!-- Cancellation Notifications (Targeted to this student's enrolled classes) -->
        @if($student->sessionNotifications->isNotEmpty())
            <div class="bg-white rounded-lg border border-red-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-red-100 bg-red-50/70 flex items-center justify-between">
                    <h3 class="font-bold text-sm text-red-900">{{ __('app.student_notifications_title') }}</h3>
                    <span class="font-mono text-xs font-semibold text-red-700">
                        {{ $student->sessionNotifications->whereNull('read_at')->count() }} baru
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($student->sessionNotifications->take(5) as $notif)
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $notif->isUnread() ? 'bg-red-50/20' : '' }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">
                                        {{ __('app.session_status_cancelled') }}
                                    </span>
                                    <p class="font-semibold text-sm text-slate-900">{{ $notif->title }}</p>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">{{ $notif->message }}</p>
                            </div>
                            <div class="shrink-0">
                                @if($notif->isUnread())
                                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-3 py-1.5 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-xs font-semibold transition">
                                            {{ __('app.mark_as_read') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">{{ __('app.read_badge') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Classes -->
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-stone-50/60">
                    <h3 class="font-bold text-sm text-slate-900">Jadwal Kelas Saya</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($student->courseClasses as $class)
                        <div class="px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 sm:gap-4">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 truncate">{{ $class->name }}</p>
                                <p class="text-xs text-slate-500 truncate">{{ $class->program->name }} • Tutor: {{ $class->tutor?->name ?? '-' }}</p>
                            </div>
                            <div class="sm:text-right text-xs shrink-0">
                                <p class="font-medium text-slate-900">{{ $class->schedule_days }}</p>
                                <p class="font-mono text-slate-500">{{ $class->scheduleTimeRange() }} ({{ $class->room ?: 'Umum' }})</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-500">Belum terdaftar di kelas manapun.</div>
                    @endforelse
                </div>
            </div>

            <!-- Tuitions -->
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-stone-50/60">
                    <h3 class="font-bold text-sm text-slate-900">Status Tagihan SPP</h3>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($student->tuitions as $tuition)
                        <div class="px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 truncate">{{ $tuition->periodLabel() }}</p>
                                <p class="text-xs font-mono text-slate-500">{{ $tuition->invoice_number }} • {{ $tuition->formattedAmount() }}</p>
                            </div>
                            <span class="inline-flex px-2.5 py-0.5 rounded text-xs font-semibold {{ $tuition->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-orange-50 text-orange-700 border border-orange-200' }}">
                                {{ $tuition->status === 'paid' ? 'Lunas' : 'Belum Lunas' }}
                            </span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-sm text-slate-500">Belum ada tagihan SPP.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endif
@endsection
