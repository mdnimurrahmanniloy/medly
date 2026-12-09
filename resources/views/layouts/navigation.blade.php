@php
    $user = auth()->user();
    $role = $user->role ?? 'patient';
@endphp

{{-- Dark overlay behind the menu on small screens --}}
<div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

<aside :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
       class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 lg:translate-x-0">

    {{-- Brand --}}
    <div class="flex items-center justify-between px-5 py-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-600 text-white">
                <x-ui.icon name="cross" class="h-5 w-5" />
            </span>
            <span class="text-lg font-semibold tracking-tight text-slate-900">Medly</span>
        </a>
        <button type="button" @click="sidebar = false" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close menu">
            <x-ui.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Links --}}
    <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-4">
        <div class="space-y-1">
            <x-ui.nav-item :href="route('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Dashboard</x-ui.nav-item>
        </div>

        @if ($role === 'patient')
            <div>
                <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">My family</p>
                <div class="space-y-1">
                    @if (Route::has('family.index'))
                        <x-ui.nav-item :href="route('family.index')" icon="users" :active="request()->routeIs('family.*', 'health.*', 'allergies.*', 'conditions.*')">Family</x-ui.nav-item>
                    @endif
                    @if (Route::has('visits.index'))
                        <x-ui.nav-item :href="route('visits.index')" icon="clipboard" :active="request()->routeIs('visits.*')">Visits</x-ui.nav-item>
                    @endif
                    @if (Route::has('appointments.index'))
                        <x-ui.nav-item :href="route('appointments.index')" icon="calendar" :active="request()->routeIs('appointments.*')">Appointments</x-ui.nav-item>
                    @endif
                    @if (Route::has('tests.index'))
                        <x-ui.nav-item :href="route('tests.index')" icon="flask" :active="request()->routeIs('tests.*')">Test reports</x-ui.nav-item>
                    @endif
                </div>
            </div>

            <div>
                <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Health</p>
                <div class="space-y-1">
                    @if (Route::has('medications.index'))
                        <x-ui.nav-item :href="route('medications.index')" icon="pill" :active="request()->routeIs('medications.*')">Medicines</x-ui.nav-item>
                    @endif
                    @if (Route::has('reminders.index'))
                        <x-ui.nav-item :href="route('reminders.index')" icon="alarm" :active="request()->routeIs('reminders.*')">Reminders</x-ui.nav-item>
                    @endif
                    @if (Route::has('vaccinations.index'))
                        <x-ui.nav-item :href="route('vaccinations.index')" icon="syringe" :active="request()->routeIs('vaccinations.*')">Vaccinations</x-ui.nav-item>
                    @endif
                    @if (Route::has('documents.index'))
                        <x-ui.nav-item :href="route('documents.index')" icon="file" :active="request()->routeIs('documents.*')">Documents</x-ui.nav-item>
                    @endif
                    @if (Route::has('measurements.index'))
                        <x-ui.nav-item :href="route('measurements.index')" icon="activity" :active="request()->routeIs('measurements.*')">Readings</x-ui.nav-item>
                    @endif
                    @if (Route::has('notifications.index'))
                        <x-ui.nav-item :href="route('notifications.index')" icon="bell" :active="request()->routeIs('notifications.*')">Alerts</x-ui.nav-item>
                    @endif
                </div>
            </div>

            <div>
                <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Share and export</p>
                <div class="space-y-1">
                    @if (Route::has('sharing.index'))
                        <x-ui.nav-item :href="route('sharing.index')" icon="share" :active="request()->routeIs('sharing.*')">Sharing</x-ui.nav-item>
                    @endif
                    @if (Route::has('export.create'))
                        <x-ui.nav-item :href="route('export.create')" icon="download" :active="request()->routeIs('export.*')">Health summary</x-ui.nav-item>
                    @endif
                </div>
            </div>

            <div>
                <p class="mb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Security</p>
                <div class="space-y-1">
                    @if (Route::has('audit.index'))
                        <x-ui.nav-item :href="route('audit.index')" icon="clock" :active="request()->routeIs('audit.*')">Activity log</x-ui.nav-item>
                    @endif
                </div>
            </div>
        @endif

        @if ($role === 'doctor' && Route::has('doctor.status'))
            <div class="space-y-1">
                <x-ui.nav-item :href="route('doctor.status')" icon="shield" :active="request()->routeIs('doctor.status')">Verification</x-ui.nav-item>
            </div>
        @endif

        @if ($role === 'admin' && Route::has('admin.doctors.index'))
            <div class="space-y-1">
                <x-ui.nav-item :href="route('admin.doctors.index')" icon="stethoscope" :active="request()->routeIs('admin.doctors.*')">Doctors</x-ui.nav-item>
            </div>
        @endif
    </nav>

    {{-- Signed-in user --}}
    <div class="border-t border-slate-200 p-3">
        <div class="flex items-center gap-3 px-2 py-2">
            <x-ui.avatar :name="$user->name" />
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-slate-900">{{ $user->name }}</p>
                <p class="text-xs capitalize text-slate-500">{{ $role }}</p>
            </div>
        </div>
        <div class="mt-1 space-y-1">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-600 hover:bg-slate-100">
                <x-ui.icon name="user" class="h-5 w-5" /> Profile
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-100">
                    <x-ui.icon name="logout" class="h-5 w-5" /> Log out
                </button>
            </form>
        </div>
    </div>
</aside>
