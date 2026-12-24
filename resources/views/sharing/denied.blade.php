<x-guest-layout>
    @php
        $messages = [
            'doctor_only' => ['lock', 'Doctor accounts only', 'Shared records can only be opened with a verified doctor account. You are logged in with a different kind of account.'],
            'not_verified' => ['shield', 'Your license is not verified yet', 'Your doctor account must be approved by an admin before you can open shared records. Check your verification status.'],
            'expired' => ['clock', 'This link has expired', 'The sharing time is over. Ask the patient to create a new sharing session.'],
            'revoked' => ['lock', 'This link was cancelled', 'The patient stopped this sharing session. Ask them for a new one if you still need access.'],
            'unknown' => ['warning', 'Link not found', 'Check that you copied the whole link.'],
        ];
        [$icon, $title, $text] = $messages[$reason] ?? $messages['unknown'];
    @endphp

    <div class="text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
            <x-ui.icon :name="$icon" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-4xl leading-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
        <div class="mt-6 flex justify-center gap-2">
            @if ($reason === 'not_verified')
                <x-ui.button :href="route('doctor.status')">Verification status</x-ui.button>
            @endif
            <x-ui.button :href="route('dashboard')" variant="secondary">Dashboard</x-ui.button>
        </div>
    </div>
</x-guest-layout>
