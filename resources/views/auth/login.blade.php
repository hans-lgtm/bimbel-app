<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0F172A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>{{ __('app.sign_in') }} — {{ $institution->institution_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'ui-monospace', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { max-width: 100%; overflow-x: clip; }
    </style>
</head>
<body class="min-h-screen bg-stone-100 flex items-center justify-center p-3 sm:p-4 text-slate-900">
    <div class="w-full max-w-md min-w-0">
        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-8 shadow-xs">
            <div class="mb-6 sm:mb-7 border-b border-slate-100 pb-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="inline-flex items-center gap-2.5 min-w-0">
                        @if($institution->logoUrl())
                            <div class="w-9 h-9 rounded-md border border-slate-200 bg-white flex items-center justify-center overflow-hidden p-0.5">
                                <img src="{{ $institution->logoUrl() }}" alt="{{ $institution->institution_name }}" class="max-w-full max-h-full object-contain">
                            </div>
                        @else
                            <span class="w-9 h-9 rounded-md bg-slate-900 text-white font-bold text-xs flex items-center justify-center border-b-2 border-orange-500">
                                {{ $institution->monogram() }}
                            </span>
                        @endif
                        <span class="text-xs font-bold uppercase tracking-widest text-orange-600">{{ __('app.login_subtitle') }}</span>
                    </div>
                    <div class="inline-flex items-center rounded-md border border-slate-200 bg-stone-50 p-0.5 text-[11px] font-bold">
                        <a href="{{ route('locale.switch', 'id') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'id' ? 'bg-slate-900 text-white' : 'text-slate-500' }}">ID</a>
                        <a href="{{ route('locale.switch', 'en') }}" class="px-2 py-0.5 rounded {{ app()->getLocale() === 'en' ? 'bg-slate-900 text-white' : 'text-slate-500' }}">EN</a>
                    </div>
                </div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $institution->institution_name }}</h1>
                <p class="text-sm text-slate-500 mt-0.5">{{ $institution->institution_tagline ?: config('bimbel.tagline') }}</p>
            </div>

            @if(session('success'))
                <div class="mb-4 rounded-md bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('app.email') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                        class="w-full rounded-md border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none"
                        placeholder="nama@email.com">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">{{ __('app.password') }}</label>
                    <input type="password" id="password" name="password" required
                        class="w-full rounded-md border border-slate-300 px-3.5 py-2.5 text-sm focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10 outline-none"
                        placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <span class="text-xs">{{ __('app.remember_me') }}</span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 rounded-md text-sm transition border-b-2 border-orange-500">
                    {{ __('app.sign_in') }}
                </button>
            </form>

            @if(config('app.demo_mode'))
                <div class="mt-6 pt-5 border-t border-slate-100 text-xs text-slate-600 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <p class="font-bold text-slate-800 uppercase tracking-wider text-[10px]">{{ __('app.demo_accounts') }}</p>
                        <span class="px-2 py-0.5 rounded bg-orange-50 text-orange-700 border border-orange-200 font-semibold text-[10px] uppercase">{{ __('app.demo_mode_badge') }}</span>
                    </div>
                    <p class="text-[11px] text-slate-500">{{ __('app.demo_fill_hint') }}</p>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="fillDemo('admin@bimbel.test', 'password')"
                            class="px-2.5 py-2 rounded-md border border-slate-200 bg-stone-50 hover:bg-slate-900 hover:text-white text-slate-800 font-semibold text-[11px] transition">
                            Admin
                        </button>
                        <button type="button" onclick="fillDemo('budi@bimbel.test', 'password')"
                            class="px-2.5 py-2 rounded-md border border-slate-200 bg-stone-50 hover:bg-slate-900 hover:text-white text-slate-800 font-semibold text-[11px] transition">
                            Tutor
                        </button>
                        <button type="button" onclick="fillDemo('siswa@bimbel.test', 'password')"
                            class="px-2.5 py-2 rounded-md border border-slate-200 bg-stone-50 hover:bg-slate-900 hover:text-white text-slate-800 font-semibold text-[11px] transition">
                            {{ __('app.role_student') }}
                        </button>
                    </div>
                </div>
                <script>
                    function fillDemo(email, password) {
                        document.getElementById('email').value = email;
                        document.getElementById('password').value = password;
                    }
                </script>
            @endif
        </div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
