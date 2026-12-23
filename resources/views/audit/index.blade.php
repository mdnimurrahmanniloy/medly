<x-app-layout>
    @php
        $tones = ['document' => 'blue', 'medication' => 'teal', 'measurement' => 'amber'];
    @endphp

    <x-ui.page-header title="Activity log" subtitle="A permanent record of who did what, and when. Entries cannot be edited or deleted." />

    <form method="GET" action="{{ route('audit.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.select name="family_member_id" class="!w-56">
            <option value="">All family members</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
        @if (request('family_member_id'))
            <x-ui.button :href="route('audit.index')" variant="ghost">Clear</x-ui.button>
        @endif
    </form>

    <x-ui.card padding="p-0">
        @if ($logs->isEmpty())
            <x-ui.empty icon="clock" title="No activity yet" text="Actions such as adding a medicine or uploading a document will appear here." />
        @else
            <div class="m-compact overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">When</th>
                            <th class="px-5 py-3 text-left font-medium">Who</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Action</th>
                            <th class="px-5 py-3 text-left font-medium">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $log->created_at->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3">{{ $log->user->name ?? 'Deleted user' }}</td>
                                <td class="px-5 py-3">{{ $log->familyMember->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :color="$tones[\Illuminate\Support\Str::before($log->action, '.')] ?? 'slate'">{{ $log->actionLabel() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $log->description ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-app-layout>
