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

        @if(config('webpush.vapid.public_key'))
            <!-- Device Web Push Notification Opt-in -->
            <div id="push-notif-card" class="hidden bg-white rounded-lg border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="font-bold text-sm text-slate-900">{{ __('app.push_title') }}</h3>
                    <p id="push-notif-desc" class="text-xs text-slate-500 mt-0.5">{{ __('app.push_desc') }}</p>
                </div>
                <div class="shrink-0 flex items-center gap-2">
                    <span id="push-notif-badge" class="hidden px-2.5 py-1 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        {{ __('app.push_enabled_status') }}
                    </span>
                    <button type="button" id="push-enable-btn" onclick="enableWebPush()"
                        class="hidden px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500 transition">
                        {{ __('app.push_enable') }}
                    </button>
                    <button type="button" id="push-disable-btn" onclick="disableWebPush()"
                        class="hidden px-3 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-xs font-semibold transition">
                        {{ __('app.push_disable') }}
                    </button>
                </div>
            </div>
            <script>
                (function () {
                    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                        return;
                    }

                    const vapidPublicKey = @json(config('webpush.vapid.public_key'));
                    const csrfToken = @json(csrf_token());
                    const storeUrl = @json(route('push-subscriptions.store'));
                    const destroyUrl = @json(route('push-subscriptions.destroy'));
                    const blockedText = @json(__('app.push_blocked_status'));

                    function urlBase64ToUint8Array(base64String) {
                        const padding = '='.repeat((4 - base64String.length % 4) % 4);
                        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                        const rawData = window.atob(base64);
                        const outputArray = new Uint8Array(rawData.length);
                        for (let i = 0; i < rawData.length; ++i) {
                            outputArray[i] = rawData.charCodeAt(i);
                        }
                        return outputArray;
                    }

                    async function syncPushUi() {
                        const card = document.getElementById('push-notif-card');
                        const enableBtn = document.getElementById('push-enable-btn');
                        const disableBtn = document.getElementById('push-disable-btn');
                        const badge = document.getElementById('push-notif-badge');
                        const desc = document.getElementById('push-notif-desc');

                        card.classList.remove('hidden');

                        if (Notification.permission === 'denied') {
                            desc.textContent = blockedText;
                            enableBtn.classList.add('hidden');
                            disableBtn.classList.add('hidden');
                            badge.classList.add('hidden');
                            return;
                        }

                        const reg = await navigator.serviceWorker.ready;
                        const sub = await reg.pushManager.getSubscription();

                        if (sub) {
                            badge.classList.remove('hidden');
                            disableBtn.classList.remove('hidden');
                            enableBtn.classList.add('hidden');
                        } else {
                            badge.classList.add('hidden');
                            disableBtn.classList.add('hidden');
                            enableBtn.classList.remove('hidden');
                        }
                    }

                    window.enableWebPush = async function () {
                        try {
                            const permission = await Notification.requestPermission();
                            if (permission !== 'granted') {
                                await syncPushUi();
                                return;
                            }

                            const reg = await navigator.serviceWorker.ready;
                            let sub = await reg.pushManager.getSubscription();
                            if (!sub) {
                                sub = await reg.pushManager.subscribe({
                                    userVisibleOnly: true,
                                    applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
                                });
                            }

                            const payload = sub.toJSON();
                            if (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings.length) {
                                payload.contentEncoding = PushManager.supportedContentEncodings[0];
                            }

                            await fetch(storeUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify(payload),
                            });

                            await syncPushUi();
                        } catch (e) {}
                    };

                    window.disableWebPush = async function () {
                        try {
                            const reg = await navigator.serviceWorker.ready;
                            const sub = await reg.pushManager.getSubscription();
                            if (sub) {
                                await fetch(destroyUrl, {
                                    method: 'DELETE',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken,
                                    },
                                    body: JSON.stringify({ endpoint: sub.endpoint }),
                                });
                                await sub.unsubscribe();
                            }
                            await syncPushUi();
                        } catch (e) {}
                    };

                    window.addEventListener('load', () => {
                        syncPushUi().catch(() => {});
                    });
                })();
            </script>
        @endif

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
