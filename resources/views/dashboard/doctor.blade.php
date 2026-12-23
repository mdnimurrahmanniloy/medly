<x-app-layout>
    <x-ui.hero :title="'Welcome, Dr. ' . \Illuminate\Support\Str::before(auth()->user()->name, ' ')"
              subtitle="Your doctor account and verification status." />

    <x-ui.card class="max-w-2xl">
        <div class="flex items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                <x-ui.icon name="shield" class="h-6 w-6" />
            </span>
            <div>
                <h2 class="font-semibold text-slate-900">Verification</h2>

                @if (! $profile)
                    <p class="mt-1 text-sm text-slate-600">No doctor profile was found for this account.</p>
                @elseif ($profile->status === 'approved')
                    <p class="mt-2"><x-ui.badge color="green">Approved</x-ui.badge></p>
                    <p class="mt-3 text-sm text-slate-600">
                        Your license is verified. When a patient gives you a link or QR code, open it to read the records they chose to share.
                    </p>
                @elseif ($profile->status === 'rejected')
                    <p class="mt-2"><x-ui.badge color="red">Rejected</x-ui.badge></p>
                    @if ($profile->rejection_reason)
                        <p class="mt-3 text-sm text-slate-600"><span class="font-medium">Reason:</span> {{ $profile->rejection_reason }}</p>
                    @endif
                @else
                    <p class="mt-2"><x-ui.badge color="amber">Pending review</x-ui.badge></p>
                    <p class="mt-3 text-sm text-slate-600">An admin is checking your license number. This page will update when they decide.</p>
                @endif

                <p class="mt-4">
                    <x-ui.button :href="route('doctor.status')" variant="secondary" size="sm">View details</x-ui.button>
                </p>
            </div>
        </div>
    </x-ui.card>
</x-app-layout>
