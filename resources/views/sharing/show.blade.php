<x-app-layout>
    @php
        $state = $session->state();
        $badge = ['active' => ['green', 'Active'], 'expired' => ['slate', 'Expired'], 'revoked' => ['red', 'Revoked']];
    @endphp

    <x-ui.page-header title="Link and QR code" :subtitle="'For ' . $session->familyMember->name">
        <x-ui.button :href="route('sharing.index')" variant="secondary">All sessions</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="text-center">
            @if ($state === 'active')
                <div class="m-qr mx-auto w-60 max-w-full" aria-label="QR code for the sharing link">{!! $qr !!}</div>
                <p class="mt-3 text-sm text-slate-500">Scan this code to open the link.</p>
            @else
                <div class="mx-auto flex h-48 max-w-xs items-center justify-center rounded-lg bg-slate-50 text-slate-400">
                    <span class="text-sm">This session is no longer active</span>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card>
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-400">Status</dt>
                    <dd class="mt-1"><x-ui.badge :color="$badge[$state][0]">{{ $badge[$state][1] }}</x-ui.badge></dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Expires</dt>
                    <dd class="mt-1 font-medium text-slate-900">{{ $session->expires_at->format('d M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Link</dt>
                    <dd class="mt-1 break-all rounded-lg bg-slate-50 px-3 py-2 text-slate-700">{{ $link }}</dd>
                    @if ($state === 'active')
                        <button type="button" x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText(@js($link)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="mt-2 inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            <x-ui.icon name="link" class="h-4 w-4" />
                            <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
                        </button>
                    @endif
                </div>
            </dl>

            <div class="mt-6 border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between">
                    <p class="text-xs text-slate-400">Records shared</p>
                    @if ($hasConsent)
                        <x-ui.badge color="green">Consent given</x-ui.badge>
                    @else
                        <x-ui.badge color="amber">No consent yet</x-ui.badge>
                    @endif
                </div>

                @if ($counts->isEmpty())
                    <p class="mt-2 text-sm text-slate-600">None yet. A doctor who opens the link will see nothing.</p>
                @else
                    <ul class="mt-2 space-y-1 text-sm text-slate-700">
                        @foreach (\App\Services\ShareableRecords::TYPES as $type => [$label, $class])
                            @if ($counts->has($type))
                                <li>{{ $label }}: {{ $counts[$type] }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif

                @if ($state === 'active')
                    <x-ui.button :href="route('sharing.records', $session)" variant="secondary" size="sm" class="mt-3">
                        <x-ui.icon name="pencil" class="h-4 w-4" /> Choose records
                    </x-ui.button>
                @endif
            </div>

            @if ($state === 'active')
                <form method="POST" action="{{ route('sharing.revoke', $session) }}" class="mt-6 border-t border-slate-100 pt-4"
                      onsubmit="return confirm('Revoke this session? The link and QR code will stop working at once.')">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="danger">Revoke this session</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
