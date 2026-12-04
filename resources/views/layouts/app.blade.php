<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F172A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192x192.png">
    <title>@yield('title', 'Dashboard') — {{ $institution->institution_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="bg-[#F7F6F3] text-slate-900 antialiased selection:bg-orange-100 selection:text-orange-900">
    <div class="min-h-screen flex max-w-full overflow-x-clip">
        <!-- Mobile sidebar backdrop -->
        <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 z-30 bg-slate-950/40 hidden lg:hidden"></div>

        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col">
            <div class="flex items-center gap-3 px-5 h-16 border-b border-slate-200">
                @if($institution->logoUrl())
                    <div class="w-8 h-8 rounded-md border border-slate-200 bg-white flex items-center justify-center shrink-0 overflow-hidden p-0.5">
                        <img src="{{ $institution->logoUrl() }}" alt="{{ $institution->institution_name }}" class="max-w-full max-h-full object-contain">
                    </div>
                @else
                    <div class="w-8 h-8 rounded-md bg-slate-900 text-white flex items-center justify-center font-bold text-xs tracking-wider border-b-2 border-orange-500 shrink-0">
                        {{ $institution->monogram() }}
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900 truncate tracking-tight">{{ $institution->institution_name }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ $institution->institution_tagline ?: __('app.app_subtitle') }}</p>
                </div>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto text-[13px]">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('dashboard') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>{{ auth()->user()->isStudent() ? __('app.nav_student_portal') : __('app.nav_dashboard') }}</span>
                </a>

                @if(!auth()->user()->isStudent())
                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ __('app.nav_academic') }}</div>

                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('programs.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('programs.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>{{ __('app.nav_programs') }}</span>
                        </a>
                    @endif

                    <a href="{{ route('classes.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('classes.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>{{ __('app.nav_classes') }}</span>
                    </a>

                    <a href="{{ route('attendances.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('attendances.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>{{ __('app.nav_attendances') }}</span>
                    </a>
                @endif

                @if(auth()->user()->isAdmin())
                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ __('app.nav_student_finance') }}</div>

                    <a href="{{ route('students.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('students.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span>{{ __('app.nav_students') }}</span>
                    </a>

                    <a href="{{ route('tuitions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('tuitions.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span>{{ __('app.nav_tuitions') }}</span>
                    </a>

                    <a href="{{ route('certificates.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('certificates.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                        <span>{{ __('app.nav_certificates') }}</span>
                    </a>

                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ __('app.nav_tutors_group') }}</div>

                    <a href="{{ route('tutors.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('tutors.index', 'tutors.create', 'tutors.edit') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>{{ __('app.nav_tutors') }}</span>
                    </a>

                    <a href="{{ route('tutors.recap') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('tutors.recap') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>{{ __('app.nav_tutor_recap') }}</span>
                    </a>

                    <div class="pt-4 pb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">{{ __('app.nav_settings') }}</div>

                    <a href="{{ route('settings.institution.edit') }}" class="flex items-center gap-3 px-3 py-2 rounded-md transition {{ request()->routeIs('settings.institution.*') ? 'bg-orange-50 text-orange-700 font-semibold border-l-2 border-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-slate-900' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>{{ __('app.nav_institution_settings') }}</span>
                    </a>
                @endif
            </nav>

            <div class="p-4 border-t border-slate-200 bg-stone-50/70 text-xs">
                <p class="font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                <p class="text-slate-500 truncate">{{ auth()->user()->roleLabel() }}</p>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0 max-w-full">
            <header class="bg-white border-b border-slate-200 px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sticky top-0 z-20 max-w-full">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden shrink-0 -ml-1 p-2 rounded-md text-slate-600 hover:bg-stone-100" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-sm sm:text-lg font-bold text-slate-900 tracking-tight truncate min-w-0">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
                    @if(config('app.demo_mode'))
                        <span class="hidden sm:inline-flex items-center px-2 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-orange-50 text-orange-700 border border-orange-200 shrink-0">
                            {{ __('app.demo_mode_badge') }}
                        </span>
                    @endif
                    <button type="button" onclick="openOnboardingGuide()" class="inline-flex items-center gap-1.5 p-1.5 sm:px-2.5 sm:py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-stone-100 border border-slate-200 transition shrink-0" title="{{ __('app.feature_guide') }}">
                        <svg class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-orange-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="hidden md:inline">{{ __('app.feature_guide') }}</span>
                    </button>

                    <!-- Language Switcher (ID / EN) -->
                    <div class="inline-flex items-center rounded-md border border-slate-200 bg-stone-50 p-0.5 text-[10px] sm:text-[11px] font-bold shrink-0">
                        <a href="{{ route('locale.switch', 'id') }}" class="px-1.5 sm:px-2 py-1 rounded transition {{ app()->getLocale() === 'id' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-900' }}">ID</a>
                        <a href="{{ route('locale.switch', 'en') }}" class="px-1.5 sm:px-2 py-1 rounded transition {{ app()->getLocale() === 'en' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-900' }}">EN</a>
                    </div>

                    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold border shrink-0 {{ auth()->user()->isAdmin() ? 'bg-slate-900 text-white border-slate-900' : (auth()->user()->isTutor() ? 'bg-orange-50 text-orange-700 border-orange-200' : 'bg-stone-100 text-slate-700 border-slate-200') }}">
                        {{ auth()->user()->roleLabel() }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1.5 rounded-md text-[11px] sm:text-xs font-medium text-slate-600 hover:text-red-700 hover:bg-red-50 border border-slate-200 transition">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>{{ __('app.logout') }}</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-3 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto min-w-0">
                @if(session('success'))
                    <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-900 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
                        <p class="font-semibold mb-1">{{ __('app.input_errors_heading') }}</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.onboarding-guide')

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
