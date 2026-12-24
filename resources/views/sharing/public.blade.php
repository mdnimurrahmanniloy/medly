<x-guest-layout>
    @if ($state === 'active')
        <div class="text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-50 text-green-600">
                <x-ui.icon name="check" class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-4xl leading-tight text-slate-900">This sharing session is active</h1>
            <p class="mt-2 text-sm text-slate-600">It is valid until {{ $expiresAt->format('d M Y, H:i') }}.</p>
            <p class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-500">
                No patient details are shown on this page. Verified doctors can sign in to read the records the patient chose to share.
            </p>
            <div class="mt-5">
                <x-ui.button :href="route('share.open', $token)" class="w-full"><x-ui.icon name="stethoscope" class="h-4 w-4" /> I am a verified doctor: open the records</x-ui.button>
            </div>
        </div>
    @elseif ($state === 'expired')
        <div class="text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <x-ui.icon name="clock" class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-4xl leading-tight text-slate-900">This link has expired</h1>
            <p class="mt-2 text-sm text-slate-600">Ask the person who shared it to create a new sharing session.</p>
        </div>
    @elseif ($state === 'revoked')
        <div class="text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <x-ui.icon name="lock" class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-4xl leading-tight text-slate-900">This link was cancelled</h1>
            <p class="mt-2 text-sm text-slate-600">The owner stopped this sharing session. Ask them for a new one if you still need access.</p>
        </div>
    @else
        <div class="text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <x-ui.icon name="warning" class="h-6 w-6" />
            </span>
            <h1 class="mt-4 text-4xl leading-tight text-slate-900">Link not found</h1>
            <p class="mt-2 text-sm text-slate-600">Check that you copied the whole link.</p>
        </div>
    @endif
</x-guest-layout>
