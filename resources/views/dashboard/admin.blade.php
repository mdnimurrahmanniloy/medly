<x-app-layout>
    <x-ui.hero title="Admin dashboard" subtitle="Doctor verification and account overview." />

    <div class="grid grid-cols-2 gap-6 lg:grid-cols-4">
        <x-ui.stat label="Waiting for review" :value="$pendingCount" icon="clock" color="amber" :href="route('admin.doctors.index')" />
        <x-ui.stat label="Approved doctors" :value="$approvedCount" icon="shield" color="green" />
        <x-ui.stat label="Rejected" :value="$rejectedCount" icon="x" color="red" />
        <x-ui.stat label="Patient accounts" :value="$patientCount" icon="users" color="blue" />
    </div>

    <x-ui.card class="mt-6" padding="p-0">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Waiting for review</h2>
            <a href="{{ route('admin.doctors.index') }}" class="text-sm text-teal-700 hover:underline">Open verification page</a>
        </div>
        @forelse ($pending as $profile)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-0">
                <div class="min-w-0">
                    <p class="break-words text-sm font-medium text-slate-900">{{ $profile->user->name }}</p>
                    <p class="text-xs text-slate-500">License {{ $profile->license_number }}</p>
                </div>
                <x-ui.badge color="amber">Pending</x-ui.badge>
            </div>
        @empty
            <x-ui.empty icon="check" title="All caught up" text="No doctors are waiting for review." />
        @endforelse
    </x-ui.card>
</x-app-layout>
