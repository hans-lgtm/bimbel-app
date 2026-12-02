@php
    $user = auth()->user();
    $storageKey = 'bimbel_onboarding_seen_v1_' . $user->role;

    if ($user->isAdmin()) {
        $guideTitle = __('app.guide_title');
        $guideSubtitle = __('app.guide_subtitle');
        $guideSteps = [
            [
                'title' => __('app.guide_step1_title'),
                'desc' => __('app.guide_step1_desc'),
                'links' => [
                    ['url' => route('settings.institution.edit'), 'label' => __('app.nav_institution_settings')],
                ],
            ],
            [
                'title' => __('app.guide_step2_title'),
                'desc' => __('app.guide_step2_desc'),
                'links' => [
                    ['url' => route('programs.index'), 'label' => __('app.nav_programs')],
                    ['url' => route('classes.index'), 'label' => __('app.nav_classes')],
                ],
            ],
            [
                'title' => __('app.guide_step3_title'),
                'desc' => __('app.guide_step3_desc'),
                'links' => [
                    ['url' => route('students.index'), 'label' => __('app.nav_students')],
                    ['url' => route('attendances.index'), 'label' => __('app.nav_attendances')],
                ],
            ],
            [
                'title' => __('app.guide_step4_title'),
                'desc' => __('app.guide_step4_desc'),
                'links' => [
                    ['url' => route('tuitions.index'), 'label' => __('app.nav_tuitions')],
                    ['url' => route('certificates.design'), 'label' => __('app.manage_cert_bg')],
                ],
            ],
            [
                'title' => __('app.guide_step5_title'),
                'desc' => __('app.guide_step5_desc'),
                'links' => [
                    ['url' => route('tutors.recap'), 'label' => __('app.nav_tutor_recap')],
                ],
            ],
        ];
    } elseif ($user->isTutor()) {
        $guideTitle = __('app.guide_tutor_title');
        $guideSubtitle = __('app.guide_tutor_subtitle');
        $guideSteps = [
            [
                'title' => __('app.guide_tutor_step1_title'),
                'desc' => __('app.guide_tutor_step1_desc'),
                'links' => [
                    ['url' => route('classes.index'), 'label' => __('app.nav_classes')],
                ],
            ],
            [
                'title' => __('app.guide_tutor_step2_title'),
                'desc' => __('app.guide_tutor_step2_desc'),
                'links' => [
                    ['url' => route('attendances.create'), 'label' => __('app.input_attendance')],
                ],
            ],
            [
                'title' => __('app.guide_tutor_step3_title'),
                'desc' => __('app.guide_tutor_step3_desc'),
                'links' => [
                    ['url' => route('attendances.index'), 'label' => __('app.nav_attendances')],
                ],
            ],
        ];
    } else {
        $guideTitle = __('app.guide_student_title');
        $guideSubtitle = __('app.guide_student_subtitle');
        $guideSteps = [
            [
                'title' => __('app.guide_student_step1_title'),
                'desc' => __('app.guide_student_step1_desc'),
                'links' => [
                    ['url' => route('dashboard'), 'label' => __('app.nav_student_portal')],
                ],
            ],
            [
                'title' => __('app.guide_student_step2_title'),
                'desc' => __('app.guide_student_step2_desc'),
                'links' => [],
            ],
        ];
    }
@endphp

<div id="onboarding-modal"
     data-storage-key="{{ $storageKey }}"
     data-role="{{ $user->role }}"
     class="fixed inset-0 z-50 bg-slate-950/50 hidden items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-xl border border-slate-200 max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden shadow-lg my-auto">
        <!-- Header -->
        <div class="px-4 py-4 sm:px-6 sm:py-5 border-b border-slate-200 bg-stone-50/70 flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-orange-700 bg-orange-50 border border-orange-200 px-2 py-0.5 rounded">
                        {{ __('app.guide_badge') }}
                    </span>
                    <span class="inline-block text-[10px] font-semibold uppercase tracking-wider text-slate-600 bg-white border border-slate-200 px-2 py-0.5 rounded">
                        {{ $user->roleLabel() }}
                    </span>
                </div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 mt-2 tracking-tight">{{ $guideTitle }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ $guideSubtitle }}</p>
            </div>
            <button type="button" onclick="dismissOnboarding(true)" class="text-slate-400 hover:text-slate-700 p-1 rounded shrink-0" aria-label="Close">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Step Content -->
        <div class="p-4 sm:p-6 overflow-y-auto flex-1 min-w-0">
            @foreach($guideSteps as $index => $step)
                <div class="onboarding-step {{ $index === 0 ? '' : 'hidden' }}" data-step="{{ $index }}">
                    <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 mb-2">
                        <span>STEP {{ $index + 1 }} / {{ count($guideSteps) }}</span>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">{{ $step['title'] }}</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $step['desc'] }}</p>

                    @if(! empty($step['links']))
                        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-4">
                            @foreach($step['links'] as $link)
                                <a href="{{ $link['url'] }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-orange-600 hover:text-orange-700">
                                    <span>{{ __('app.guide_open_page') }}: {{ $link['label'] }}</span>
                                    <span>&rarr;</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <!-- Progress Dots -->
            <div class="flex items-center gap-1.5 mt-6">
                @foreach($guideSteps as $index => $step)
                    <button type="button" onclick="goToOnboardingStep({{ $index }})"
                        class="onboarding-dot h-1.5 rounded-full transition-all {{ $index === 0 ? 'w-6 bg-orange-600' : 'w-2 bg-slate-200' }}"></button>
                @endforeach
            </div>
        </div>

        <!-- Footer Controls -->
        <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-slate-200 bg-stone-50/70 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" onclick="dismissOnboarding(true)" class="text-xs font-medium text-slate-500 hover:text-slate-800 shrink-0">
                {{ __('app.guide_skip') }}
            </button>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" id="onboarding-prev-btn" onclick="prevOnboardingStep()"
                    class="hidden px-3.5 py-2 rounded-md border border-slate-300 bg-white hover:bg-stone-50 text-slate-700 text-xs font-semibold">
                    {{ __('app.guide_prev') }}
                </button>
                <button type="button" id="onboarding-next-btn" onclick="nextOnboardingStep()"
                    class="{{ count($guideSteps) === 1 ? 'hidden' : '' }} px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500">
                    {{ __('app.guide_next') }}
                </button>
                <button type="button" id="onboarding-finish-btn" onclick="dismissOnboarding(true)"
                    class="{{ count($guideSteps) === 1 ? '' : 'hidden' }} px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold border-b-2 border-orange-500">
                    {{ __('app.guide_finish') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let currentStep = 0;
        const totalSteps = {{ count($guideSteps) }};
        const storageKey = @json($storageKey);

        function hasSeenOnboarding() {
            try {
                if (window.localStorage) {
                    return window.localStorage.getItem(storageKey) === '1';
                }
            } catch (e) {}

            try {
                if (window.sessionStorage) {
                    return window.sessionStorage.getItem(storageKey) === '1';
                }
            } catch (e) {}

            return Boolean(window['__' + storageKey]);
        }

        function markOnboardingSeen() {
            window['__' + storageKey] = true;

            try {
                if (window.localStorage) {
                    window.localStorage.setItem(storageKey, '1');
                }
            } catch (e) {}

            try {
                if (window.sessionStorage) {
                    window.sessionStorage.setItem(storageKey, '1');
                }
            } catch (e) {}
        }

        window.openOnboardingGuide = function () {
            currentStep = 0;
            renderStep();
            const modal = document.getElementById('onboarding-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.goToOnboardingStep = function (index) {
            currentStep = Math.max(0, Math.min(totalSteps - 1, index));
            renderStep();
        };

        window.nextOnboardingStep = function () {
            if (currentStep < totalSteps - 1) {
                currentStep++;
                renderStep();
            }
        };

        window.prevOnboardingStep = function () {
            if (currentStep > 0) {
                currentStep--;
                renderStep();
            }
        };

        window.dismissOnboarding = function (persist) {
            const modal = document.getElementById('onboarding-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');

            if (persist) {
                markOnboardingSeen();
            }
        };

        function renderStep() {
            document.querySelectorAll('.onboarding-step').forEach((el, idx) => {
                el.classList.toggle('hidden', idx !== currentStep);
            });
            document.querySelectorAll('.onboarding-dot').forEach((dot, idx) => {
                dot.className = 'onboarding-dot h-1.5 rounded-full transition-all ' +
                    (idx === currentStep ? 'w-6 bg-orange-600' : 'w-2 bg-slate-200');
            });

            document.getElementById('onboarding-prev-btn').classList.toggle('hidden', currentStep === 0);
            document.getElementById('onboarding-next-btn').classList.toggle('hidden', currentStep === totalSteps - 1);
            document.getElementById('onboarding-finish-btn').classList.toggle('hidden', currentStep !== totalSteps - 1);
        }

        if (!hasSeenOnboarding()) {
            window.openOnboardingGuide();
        }
    })();
</script>
