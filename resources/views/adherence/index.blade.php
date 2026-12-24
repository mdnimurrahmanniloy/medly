<x-app-layout>
    <x-ui.page-header title="Medicine adherence" subtitle="How many scheduled doses were taken, and which ones were missed." />

    @if ($members->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="users" title="Add a family member first" text="Adherence is worked out from a family member's medicine schedule.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($members as $option)
                <a href="{{ route('adherence.index', ['family_member_id' => $option->id, 'days' => $days]) }}"
                   @class([
                       'flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium transition',
                       'border-teal-600 bg-teal-50 text-teal-700' => $member && $member->id === $option->id,
                       'border-slate-200 bg-white text-slate-600 hover:border-teal-300' => ! ($member && $member->id === $option->id),
                   ])>
                    <x-ui.avatar :name="$option->name" size="sm" />
                    {{ $option->name }}
                </a>
            @endforeach
        </div>

        @if ($member)
            <div class="mb-5 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-slate-500">Period:</span>
                @foreach ($periods as $period)
                    <a href="{{ route('adherence.index', ['family_member_id' => $member->id, 'days' => $period]) }}"
                       @class([
                           'rounded-lg border px-3 py-1 font-medium',
                           'border-teal-600 bg-teal-50 text-teal-700' => $days === $period,
                           'border-slate-200 bg-white text-slate-600 hover:border-teal-300' => $days !== $period,
                       ])>Last {{ $period }} days</a>
                @endforeach
            </div>

            @if ($result['scheduled'] === 0)
                <x-ui.card padding="p-0">
                    <x-ui.empty icon="alarm" title="No scheduled doses in this period"
                                text="Set dose times for a medicine under Reminders. Then mark each dose as taken or missed, and the adherence shows here.">
                        <x-ui.button :href="route('reminders.index')">Go to Reminders</x-ui.button>
                    </x-ui.empty>
                </x-ui.card>
            @else
                @php
                    $percent = $result['percent'];
                    $tone = $percent >= 90 ? 'green' : ($percent >= 70 ? 'amber' : 'red');
                @endphp

                <div class="mb-5 grid gap-4 sm:grid-cols-3">
                    <x-ui.stat label="Adherence" :value="$percent . '%'" icon="chart" :color="$tone" :note="$result['taken'] . ' of ' . $result['scheduled'] . ' doses taken'" />
                    <x-ui.stat label="Taken" :value="$result['taken']" icon="check" color="green" />
                    <x-ui.stat label="Missed" :value="$result['missed']" icon="warning" :color="$result['missed'] > 0 ? 'red' : 'green'" />
                </div>

                {{-- By medicine --}}
                <x-ui.card padding="p-0" class="mb-5">
                    <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">By medicine</h2>
                    <div class="m-compact overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left font-medium">Medicine</th>
                                    <th class="px-5 py-3 text-left font-medium">Taken</th>
                                    <th class="px-5 py-3 text-left font-medium">Missed</th>
                                    <th class="px-5 py-3 text-left font-medium">Adherence</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($result['medicines'] as $row)
                                    @php($rowTone = $row['percent'] >= 90 ? 'bg-green-500' : ($row['percent'] >= 70 ? 'bg-amber-500' : 'bg-red-500'))
                                    <tr>
                                        <td class="px-5 py-3 font-medium text-slate-900">{{ $row['medicine'] }}</td>
                                        <td class="px-5 py-3">{{ $row['taken'] }} of {{ $row['scheduled'] }}</td>
                                        <td class="px-5 py-3">{{ $row['missed'] }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center gap-3">
                                                <div class="h-2 w-32 overflow-hidden rounded-full bg-slate-200">
                                                    <div class="h-2 rounded-full {{ $rowTone }}" style="width: {{ $row['percent'] }}%"></div>
                                                </div>
                                                <span class="font-semibold text-slate-800">{{ $row['percent'] }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-ui.card>

                {{-- Missed doses --}}
                <x-ui.card padding="p-0">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Missed doses</h2>
                        <x-ui.badge :color="$result['missed'] > 0 ? 'red' : 'green'">{{ $result['missed'] }}</x-ui.badge>
                    </div>

                    @forelse ($result['missedDoses']->take(50) as $dose)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-slate-900">{{ $dose['medicine'] }}</p>
                                <p class="text-xs text-slate-500">{{ $dose['when']->format('d M Y') }} at {{ $dose['when']->format('g:i A') }}</p>
                            </div>
                            <x-ui.badge :color="$dose['reason'] === 'Marked as missed' ? 'red' : 'slate'">{{ $dose['reason'] }}</x-ui.badge>
                        </div>
                    @empty
                        <x-ui.empty icon="check" title="No missed doses" text="Every scheduled dose in this period was taken." />
                    @endforelse

                    @if ($result['missedDoses']->count() > 50)
                        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">Showing the 50 most recent of {{ $result['missedDoses']->count() }}.</p>
                    @endif
                </x-ui.card>

                <p class="mt-3 text-xs text-slate-500">
                    A dose counts as taken only when it is marked as taken. A scheduled dose with no answer counts as missed.
                    Doses later today are not counted yet.
                </p>
            @endif
        @endif
    @endif
</x-app-layout>
