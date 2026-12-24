<x-app-layout>
    <x-ui.page-header title="Health readings" subtitle="Blood sugar, blood pressure, heart rate and more.">
        <x-ui.button :href="route('measurements.chart')" variant="secondary"><x-ui.icon name="chart" class="h-4 w-4" /> View chart</x-ui.button>
        <x-ui.button :href="route('measurements.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add reading</x-ui.button>
    </x-ui.page-header>

    <form method="GET" action="{{ route('measurements.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.select name="family_member_id" class="!w-52">
            <option value="">All family members</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="reference_range_id" class="!w-60">
            <option value="">All types</option>
            @foreach ($ranges as $range)
                <option value="{{ $range->id }}" @selected((int) request('reference_range_id') === $range->id)>{{ $range->type }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
        @if (request('family_member_id') || request('reference_range_id'))
            <x-ui.button :href="route('measurements.index')" variant="ghost">Clear</x-ui.button>
        @endif
    </form>

    <x-ui.card padding="p-0">
        @if ($measurements->isEmpty())
            <x-ui.empty icon="activity" title="No readings yet" text="Log a reading. If it is outside the normal range you will get an alert.">
                <x-ui.button :href="route('measurements.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add reading</x-ui.button>
            </x-ui.empty>
        @else
            <div class="m-compact overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">When</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Reading</th>
                            <th class="px-5 py-3 text-left font-medium">Value</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($measurements as $measurement)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $measurement->measured_at->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3">{{ $measurement->familyMember->name }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $measurement->referenceRange->type }}</p>
                                    <p class="text-xs text-slate-500">Normal: {{ $measurement->referenceRange->rangeText() }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-base font-semibold text-slate-900">
                                    {{ $measurement->value }} <span class="text-xs font-normal text-slate-500">{{ $measurement->referenceRange->unit }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    {{-- Words as well as colour, so the status is clear without colour. --}}
                                    @if ($measurement->status === 'high')
                                        <x-ui.badge color="red"><x-ui.icon name="warning" class="h-3.5 w-3.5" /> High</x-ui.badge>
                                    @elseif ($measurement->status === 'low')
                                        <x-ui.badge color="blue"><x-ui.icon name="warning" class="h-3.5 w-3.5" /> Low</x-ui.badge>
                                    @else
                                        <x-ui.badge color="green"><x-ui.icon name="check" class="h-3.5 w-3.5" /> Normal</x-ui.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('measurements.destroy', $measurement) }}" class="inline" onsubmit="return confirm('Delete this reading?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete reading"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <p class="mt-3 text-xs text-slate-500">Alerts are for awareness only. They do not replace a doctor.</p>
</x-app-layout>
