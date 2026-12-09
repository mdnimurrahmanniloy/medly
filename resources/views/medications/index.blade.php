<x-app-layout>
    <x-ui.page-header title="Medicines" subtitle="What each family member takes, and for how long.">
        <x-ui.button :href="route('medications.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add medicine</x-ui.button>
    </x-ui.page-header>

    {{-- Filter --}}
    <form method="GET" action="{{ route('medications.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.select name="family_member_id" class="!w-56">
            <option value="">All family members</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
        @if (request('family_member_id'))
            <x-ui.button :href="route('medications.index')" variant="ghost">Clear</x-ui.button>
        @endif
    </form>

    <x-ui.card padding="p-0">
        @if ($medications->isEmpty())
            <x-ui.empty icon="pill" title="No medicines recorded yet" text="Add a medicine to keep track of the dose and dates. It is checked against known allergies.">
                <x-ui.button :href="route('medications.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add medicine</x-ui.button>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Medicine</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Dose</th>
                            <th class="px-5 py-3 text-left font-medium">Dates</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($medications as $medication)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $medication->name }}</p>
                                    @if ($medication->drugClass)
                                        <x-ui.badge class="mt-1">{{ $medication->drugClass->name }}</x-ui.badge>
                                    @endif
                                    @if ($medication->prescriber)
                                        <p class="text-xs text-slate-500">Prescribed by {{ $medication->prescriber }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-2">
                                        <x-ui.avatar :name="$medication->familyMember->name" size="sm" />
                                        {{ $medication->familyMember->name }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">{{ $medication->dose ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">
                                    {{ $medication->start_date->format('d M Y') }}
                                    <span class="text-slate-400">to</span>
                                    {{ $medication->end_date ? $medication->end_date->format('d M Y') : 'no end date' }}
                                </td>
                                <td class="px-5 py-3">
                                    @if ($medication->stopped_at)
                                        <x-ui.badge>Stopped {{ $medication->stopped_at->format('d M') }}</x-ui.badge>
                                    @elseif ($medication->isActive())
                                        <x-ui.badge color="green">Active</x-ui.badge>
                                    @else
                                        <x-ui.badge>Ended</x-ui.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button :href="route('medications.edit', $medication)" variant="secondary" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit</x-ui.button>
                                        @if ($medication->isActive())
                                            <form method="POST" action="{{ route('medications.stop', $medication) }}" onsubmit="return confirm('Stop this medicine today?')">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="warning" size="sm">Stop</x-ui.button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('medications.destroy', $medication) }}" onsubmit="return confirm('Delete this medicine?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete medicine"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
                                        </form>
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
