<x-app-layout>
    <x-ui.page-header title="Verification status" subtitle="Where your doctor registration stands." />

    <x-ui.card class="max-w-2xl">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">License number</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $profile->license_number }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-slate-400">Status</dt>
                <dd class="mt-1">
                    @if ($profile->status === 'approved')
                        <x-ui.badge color="green">Approved</x-ui.badge>
                    @elseif ($profile->status === 'rejected')
                        <x-ui.badge color="red">Rejected</x-ui.badge>
                    @else
                        <x-ui.badge color="amber">Pending review</x-ui.badge>
                    @endif
                </dd>
            </div>
        </dl>

        <div class="mt-5 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
            @if ($profile->status === 'approved')
                Your license has been verified.
            @elseif ($profile->status === 'rejected')
                <p><span class="font-medium text-slate-800">Reason:</span> {{ $profile->rejection_reason }}</p>
            @else
                An admin will review your license number soon. This page shows the result as soon as they decide.
                @if ($profile->resubmit_count > 0)
                    <p class="mt-1 text-xs text-slate-500">Sent again {{ $profile->resubmit_count }} {{ \Illuminate\Support\Str::plural('time', $profile->resubmit_count) }}.</p>
                @endif
            @endif
        </div>
    </x-ui.card>

    @if ($profile->canResubmit())
        <x-ui.card class="mt-6 max-w-2xl">
            <h2 class="font-semibold text-slate-900">Fix it and send it again</h2>
            <p class="mb-4 mt-1 text-sm text-slate-600">Check your license number, correct it if it was wrong, and send it for review again.</p>

            <form method="POST" action="{{ route('doctor.resubmit') }}">
                @csrf
                @method('PATCH')

                <x-ui.field label="Medical license number" name="license_number">
                    <x-ui.input id="license_number" name="license_number" type="text" required :value="old('license_number', $profile->license_number)" />
                </x-ui.field>

                <x-ui.button type="submit">Send for review again</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-app-layout>
