<x-app-layout>
    @php
        $badge = ['active' => ['green', 'Active'], 'expired' => ['slate', 'Expired'], 'revoked' => ['red', 'Revoked']];
    @endphp

    <x-ui.page-header title="Sharing sessions" subtitle="Temporary links and QR codes you can give a doctor. You can stop any of them at any time.">
        <x-ui.button :href="route('sharing.create')"><x-ui.icon name="plus" class="h-4 w-4" /> New sharing session</x-ui.button>
    </x-ui.page-header>

    <x-ui.card padding="p-0">
        @if ($sessions->isEmpty())
            <x-ui.empty icon="share" title="No sharing sessions yet" text="Create a session to get a link and a QR code that stop working after the time you choose.">
                <x-ui.button :href="route('sharing.create')"><x-ui.icon name="plus" class="h-4 w-4" /> New sharing session</x-ui.button>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Records</th>
                            <th class="px-5 py-3 text-left font-medium">Created</th>
                            <th class="px-5 py-3 text-left font-medium">Expires</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sessions as $session)
                            @php($state = $session->state())
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-2">
                                        <x-ui.avatar :name="$session->familyMember->name" size="sm" />
                                        {{ $session->familyMember->name }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $session->records_count }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $session->created_at->format('d M Y, H:i') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $session->expires_at->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :color="$badge[$state][0]">{{ $badge[$state][1] }}</x-ui.badge>
                                    @if ($state === 'revoked' && $session->revoked_at)
                                        <p class="mt-1 text-xs text-slate-500">{{ $session->revoked_at->format('d M, H:i') }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button :href="route('sharing.show', $session)" variant="secondary" size="sm"><x-ui.icon name="qr" class="h-4 w-4" /> Link and QR</x-ui.button>
                                        @if ($state === 'active')
                                            <form method="POST" action="{{ route('sharing.revoke', $session) }}" onsubmit="return confirm('Revoke this session? The link and QR code will stop working at once.')">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="danger" size="sm">Revoke</x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-app-layout>
