<!DOCTYPE html>
<html class="no-anim" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Medly') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts._theme')
    <script>
        // Content is only hidden for the entrance when this script runs, so the page always works without it.
        document.documentElement.classList.remove('no-anim');
    </script>
</head>
<body class="antialiased">
    <header class="m-glass sticky top-0 z-30">
        <div class="mx-auto flex max-w-[100rem] items-center justify-between px-5 py-4 sm:px-8">
            <a href="/"><x-ui.logo /></a>
            <div class="flex items-center gap-1 sm:gap-2">
                <x-ui.theme-toggle />
                @auth
                    <x-ui.button :href="route('dashboard')">Go to dashboard</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" class="!px-3">Log in</x-ui.button>
                    <x-ui.button :href="route('register')" class="!px-4">Create account</x-ui.button>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="lg:grid lg:min-h-[calc(100svh-4.75rem)] lg:grid-cols-[minmax(0,7fr)_minmax(0,6fr)]">
        <div class="flex flex-col justify-end px-5 pb-12 pt-12 sm:px-8 lg:pb-[max(2.5rem,8vh)] lg:pt-8 lg:pl-[max(2rem,calc((100vw-100rem)/2+2rem))] lg:pr-14">
            <h1 class="m-title text-slate-900" aria-label="Your family’s health, kept in one calm place">
                @foreach (['Your', 'family’s', 'health,', 'kept', 'in'] as $i => $word)
                    <span class="m-word" style="--i:{{ $i }}" aria-hidden="true"><span>{{ $word }}</span></span>
                @endforeach
                <em class="m-word" style="--i:5.5" aria-hidden="true"><span>one calm place</span></em>
            </h1>
            <p class="m-rise mt-7 max-w-md text-lg text-slate-600" style="--i:8">Prescriptions, reports, medicines, readings and vaccinations for everyone you care for. Shared with a doctor only when you say so.</p>
            <div class="m-rise mt-8 flex flex-wrap gap-3" style="--i:9.5">
                @auth
                    <x-ui.button :href="route('dashboard')" class="!px-7 !py-3.5 !text-base">Open my dashboard</x-ui.button>
                @else
                    <x-ui.button :href="route('register')" class="!px-7 !py-3.5 !text-base">Create your account</x-ui.button>
                    <x-ui.button :href="route('doctor.register')" variant="ghost" class="!px-4 !py-3.5 !text-base">I am a doctor</x-ui.button>
                @endauth
            </div>
        </div>
        <div class="m-flower relative h-[22rem] sm:h-[28rem] lg:h-auto" aria-hidden="true"><canvas data-petals class="absolute inset-0 h-full w-full opacity-0 transition-opacity duration-500"></canvas></div>
    </section>

    {{-- What Medly keeps, as a numbered index --}}
    <section class="mx-auto max-w-[100rem] px-5 py-20 sm:px-8 lg:py-32">
        <h2 class="m-show max-w-3xl text-5xl leading-[1.05] text-slate-900 sm:text-6xl">Eight things you no longer have to <em>remember</em></h2>
        <ol class="mt-14 grid gap-x-16 md:grid-cols-2">
            @foreach ([
                ['Who is allergic to what', 'Blood group, allergies, conditions and an emergency contact for each person.'],
                ['When the next dose is', 'Dose times and reminders, with a warning when a medicine matches an allergy.'],
                ['Where that report went', 'Prescriptions and reports as PDF or photo, found by person, type or date.'],
                ['Whether a reading is normal', 'Charts with the normal range marked, and an alert when a value is outside it.'],
                ['Which vaccine is due', 'What has been given, what is due now, and what is overdue.'],
                ['What the doctor said', 'Each visit with its diagnosis, notes and the tests still to come back.'],
                ['Who is helping', 'A caregiver can view or edit one person’s records, until you take it back.'],
                ['What happened when', 'Visits, tests and medicine changes on one timeline.'],
            ] as $i => [$title, $text])
                <li class="m-show m-rule relative grid grid-cols-[3rem_minmax(0,1fr)] py-7 text-slate-300" style="--i:{{ $i % 2 }}">
                    <span class="m-serif m-accent text-xl tabular-nums">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div>
                        <h3 class="m-serif text-3xl leading-tight text-slate-900">{{ $title }}</h3>
                        <p class="mt-2 max-w-md text-slate-600">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Sharing with a doctor --}}
    <section class="m-deep">
        <div class="mx-auto max-w-[100rem] px-5 py-20 sm:px-8 lg:py-32">
            <h2 class="m-show max-w-3xl text-5xl leading-[1.05] sm:text-6xl">A doctor sees what you choose, <em>for as long as you choose</em></h2>
            <ol class="mt-14 grid gap-10 md:grid-cols-3 md:gap-8">
                @foreach ([
                    ['Pick how long', 'One hour, 24 hours or 7 days. After that the link stops working.'],
                    ['Tick what to share', 'Only the visits, reports, medicines and readings you tick can be seen.'],
                    ['Show the QR code', 'A verified doctor scans it and reads. Each time they look, it is written to your activity log.'],
                ] as $i => [$title, $text])
                    <li class="m-show m-rule relative pt-5" style="--i:{{ $i }}">
                        <span class="m-serif text-xl opacity-80">{{ $i + 1 }}</span>
                        <h3 class="m-serif mt-6 text-3xl">{{ $title }}</h3>
                        <p class="mt-2 opacity-90">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <footer class="mx-auto flex max-w-[100rem] flex-wrap items-end justify-between gap-6 px-5 py-12 text-sm text-slate-600 sm:px-8">
        <x-ui.logo size="lg" />
        <p>A CSE470 Software Engineering project. It does not replace a doctor.</p>
    </footer>

    <script src="{{ asset('js/medly-petals.js') }}?v=1" defer onerror="document.querySelector('.m-flower').classList.add('m-art')"></script>
    <script>
        // Each part appears once, when you scroll to it.
        (function () {
            var parts = document.querySelectorAll('.m-show');
            if (!('IntersectionObserver' in window)) { parts.forEach(function (p) { p.classList.add('is-in'); }); return; }
            var watch = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); watch.unobserve(e.target); } });
            }, { rootMargin: '0px 0px -12% 0px' });
            parts.forEach(function (p) { watch.observe(p); });
        })();
    </script>
</body>
</html>
