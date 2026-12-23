@php
    $user = auth()->user();
    $role = $user->role ?? 'patient';
@endphp

{{-- Dark overlay behind the menu on small screens --}}
<div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

<aside :class="{ 'is-open': sidebar }"
       class="m-side fixed inset-y-0 left-0 z-40 flex w-64 flex-col lg:sticky lg:top-0 lg:h-screen lg:shrink-0">

    {{-- Brand --}}
    <div class="flex items-center justify-between m-brand px-5 pb-4 pt-6">
        <a href="{{ route('dashboard') }}"><x-ui.logo /></a>
        <button type="button" @click="sidebar = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close menu">
            <x-ui.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    {{-- Links --}}
    <nav class="m-links flex-1 space-y-3 overflow-y-auto px-3 pb-3" x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest' })">
        <div class="space-y-0">
            <x-ui.nav-item :href="route('dashboard')" :hue="\App\Support\Section::hueFor('dashboard')" icon="home" :active="request()->routeIs('dashboard')">Dashboard</x-ui.nav-item>
        </div>

        @if ($role === 'patient')
            <div>
                <p class="mb-1 px-2.5 text-xs text-slate-500">My family</p>
                <div class="space-y-0">
                    @if (Route::has('family.index'))
                        <x-ui.nav-item :href="route('family.index')" :hue="\App\Support\Section::hueFor('family.index')" icon="users" :active="request()->routeIs('family.*', 'health.*', 'allergies.*', 'conditions.*')">Family</x-ui.nav-item>
                    @endif
                    @if (Route::has('caregivers.index'))
                        <x-ui.nav-item :href="route('caregivers.index')" :hue="\App\Support\Section::hueFor('caregivers.index')" icon="heart" :active="request()->routeIs('caregivers.*')">Caregivers</x-ui.nav-item>
                    @endif
                    @if (Route::has('timeline.index'))
                        <x-ui.nav-item :href="route('timeline.index')" :hue="\App\Support\Section::hueFor('timeline.index')" icon="timeline" :active="request()->routeIs('timeline.*')">Timeline</x-ui.nav-item>
                    @endif
                    @if (Route::has('visits.index'))
                        <x-ui.nav-item :href="route('visits.index')" :hue="\App\Support\Section::hueFor('visits.index')" icon="clipboard" :active="request()->routeIs('visits.*')">Visits</x-ui.nav-item>
                    @endif
                    @if (Route::has('appointments.index'))
                        <x-ui.nav-item :href="route('appointments.index')" :hue="\App\Support\Section::hueFor('appointments.index')" icon="calendar" :active="request()->routeIs('appointments.*')">Appointments</x-ui.nav-item>
                    @endif
                    @if (Route::has('tests.index'))
                        <x-ui.nav-item :href="route('tests.index')" :hue="\App\Support\Section::hueFor('tests.index')" icon="flask" :active="request()->routeIs('tests.*')">Test reports</x-ui.nav-item>
                    @endif
                </div>
            </div>

            <div>
                <p class="mb-1 px-2.5 text-xs text-slate-500">Health</p>
                <div class="space-y-0">
                    @if (Route::has('medications.index'))
                        <x-ui.nav-item :href="route('medications.index')" :hue="\App\Support\Section::hueFor('medications.index')" icon="pill" :active="request()->routeIs('medications.*')">Medicines</x-ui.nav-item>
                    @endif
                    @if (Route::has('reminders.index'))
                        <x-ui.nav-item :href="route('reminders.index')" :hue="\App\Support\Section::hueFor('reminders.index')" icon="alarm" :active="request()->routeIs('reminders.*')">Reminders</x-ui.nav-item>
                    @endif
                    @if (Route::has('adherence.index'))
                        <x-ui.nav-item :href="route('adherence.index')" :hue="\App\Support\Section::hueFor('adherence.index')" icon="chart" :active="request()->routeIs('adherence.*')">Adherence</x-ui.nav-item>
                    @endif
                    @if (Route::has('vaccinations.index'))
                        <x-ui.nav-item :href="route('vaccinations.index')" :hue="\App\Support\Section::hueFor('vaccinations.index')" icon="syringe" :active="request()->routeIs('vaccinations.*')">Vaccinations</x-ui.nav-item>
                    @endif
                    @if (Route::has('documents.index'))
                        <x-ui.nav-item :href="route('documents.index')" :hue="\App\Support\Section::hueFor('documents.index')" icon="file" :active="request()->routeIs('documents.*')">Documents</x-ui.nav-item>
                    @endif
                    @if (Route::has('measurements.index'))
                        <x-ui.nav-item :href="route('measurements.index')" :hue="\App\Support\Section::hueFor('measurements.index')" icon="activity" :active="request()->routeIs('measurements.*')">Readings</x-ui.nav-item>
                    @endif
                    @if (Route::has('notifications.index'))
                        <x-ui.nav-item :href="route('notifications.index')" :hue="\App\Support\Section::hueFor('notifications.index')" icon="bell" :active="request()->routeIs('notifications.*')">Alerts</x-ui.nav-item>
                    @endif
                </div>
            </div>

            <div>
                <p class="mb-1 px-2.5 text-xs text-slate-500">Share and security</p>
                <div class="space-y-0">
                    @if (Route::has('sharing.index'))
                        <x-ui.nav-item :href="route('sharing.index')" :hue="\App\Support\Section::hueFor('sharing.index')" icon="share" :active="request()->routeIs('sharing.*')">Sharing</x-ui.nav-item>
                    @endif
                    @if (Route::has('export.create'))
                        <x-ui.nav-item :href="route('export.create')" :hue="\App\Support\Section::hueFor('export.create')" icon="download" :active="request()->routeIs('export.*')">Health summary</x-ui.nav-item>
                    @endif
                    @if (Route::has('audit.index'))
                        <x-ui.nav-item :href="route('audit.index')" :hue="\App\Support\Section::hueFor('audit.index')" icon="clock" :active="request()->routeIs('audit.*')">Activity log</x-ui.nav-item>
                    @endif
                </div>
            </div>
        @endif

        @if ($role === 'doctor' && Route::has('doctor.status'))
            <div class="space-y-0">
                <x-ui.nav-item :href="route('doctor.status')" :hue="\App\Support\Section::hueFor('doctor.status')" icon="shield" :active="request()->routeIs('doctor.status')">Verification</x-ui.nav-item>
            </div>
        @endif

        @if ($role === 'admin' && Route::has('admin.doctors.index'))
            <div class="space-y-0">
                <x-ui.nav-item :href="route('admin.doctors.index')" :hue="\App\Support\Section::hueFor('admin.doctors.index')" icon="stethoscope" :active="request()->routeIs('admin.doctors.*')">Doctors</x-ui.nav-item>
            </div>
        @endif
    </nav>

    {{-- Signed-in user --}}
    <div class="flex items-center gap-1 m-user border-t border-slate-200 p-3">
        <a href="{{ route('profile.edit') }}" class="flex min-w-0 flex-1 items-center gap-2.5 rounded-xl p-1.5 hover:bg-slate-50" title="Open my profile">
            <x-ui.avatar :name="$user->name" size="sm" />
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">{{ $user->name }}</span>
                <span class="block text-xs capitalize text-slate-500">{{ $role }}</span>
            </span>
        </a>
        <x-ui.theme-toggle />
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" aria-label="Log out" title="Log out" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                <x-ui.icon name="logout" class="h-5 w-5" />
            </button>
        </form>
    </div>
</aside>
