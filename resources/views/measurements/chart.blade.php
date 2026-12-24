<x-app-layout>
    <x-ui.page-header title="Readings chart" subtitle="How one reading changed over time.">
        <x-ui.button :href="route('measurements.index')" variant="secondary">Back to readings</x-ui.button>
    </x-ui.page-header>

    @if ($members->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="users" title="Add a family member first" text="Readings belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        <x-ui.card class="mb-5">
            <form method="GET" action="{{ route('measurements.chart') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="family_member_id" class="mb-1 block text-xs font-medium text-slate-500">Family member</label>
                    <x-ui.select id="family_member_id" name="family_member_id" class="!w-48">
                        @foreach ($members as $option)
                            <option value="{{ $option->id }}" @selected($member && $member->id === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <label for="reference_range_id" class="mb-1 block text-xs font-medium text-slate-500">Reading</label>
                    <x-ui.select id="reference_range_id" name="reference_range_id" class="!w-60">
                        @foreach ($ranges as $option)
                            <option value="{{ $option->id }}" @selected($range && $range->id === $option->id)>{{ $option->type }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <label for="days" class="mb-1 block text-xs font-medium text-slate-500">Period</label>
                    <x-ui.select id="days" name="days" class="!w-40">
                        @foreach ([30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last year'] as $value => $label)
                            <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <x-ui.button type="submit"><x-ui.icon name="chart" class="h-4 w-4" /> Show chart</x-ui.button>
            </form>
        </x-ui.card>

        @if (! $chart)
            <x-ui.card padding="p-0">
                <x-ui.empty icon="chart" title="No readings to draw"
                            text="There are no readings of this kind for this person in the chosen period. Add a reading or choose a longer period.">
                    <x-ui.button :href="route('measurements.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add reading</x-ui.button>
                </x-ui.empty>
            </x-ui.card>
        @else
            <div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-ui.stat label="Latest" :value="$stats['latest']" icon="activity" color="teal" :note="$range->unit" />
                <x-ui.stat label="Average" :value="$stats['average']" icon="chart" color="blue" :note="$range->unit" />
                <x-ui.stat label="Lowest to highest" :value="$stats['lowest'] . ' to ' . $stats['highest']" icon="timeline" color="slate" :note="$range->unit" />
                <x-ui.stat label="Outside normal range" :value="$stats['abnormal']" icon="warning" :color="$stats['abnormal'] > 0 ? 'red' : 'green'" :note="'of ' . $stats['count'] . ' readings'" />
            </div>

            <x-ui.card>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-slate-900">{{ $range->type }} ({{ $range->unit }}) for {{ $member->name }}</h2>
                    <div class="flex items-center gap-4 text-xs text-slate-600">
                        <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-full" style="background:var(--green500)"></span> Normal</span>
                        <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-full" style="background:var(--red500)"></span> High</span>
                        <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-full" style="background:var(--sky500)"></span> Low</span>
                        @if ($chart['band'])
                            <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-sm" style="background:var(--green100)"></span> Normal range</span>
                        @endif
                    </div>
                </div>

                <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" class="h-auto w-full" role="img"
                     aria-label="Line chart of {{ $range->type }} for {{ $member->name }}">
                    @if ($chart['band'])
                        <rect x="{{ $chart['band']['x'] }}" y="{{ $chart['band']['y'] }}" width="{{ $chart['band']['width'] }}" height="{{ $chart['band']['height'] }}" style="fill:var(--green100)" opacity="0.8" />
                    @endif

                    @foreach ($chart['yTicks'] as $tick)
                        <line x1="{{ $chart['left'] }}" x2="{{ $chart['right'] }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" style="stroke:var(--line)" stroke-width="1" />
                        <text x="{{ $chart['left'] - 8 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end" font-size="11" style="fill:var(--s500)">{{ $tick['label'] }}</text>
                    @endforeach

                    <line x1="{{ $chart['left'] }}" x2="{{ $chart['right'] }}" y1="{{ $chart['bottom'] }}" y2="{{ $chart['bottom'] }}" style="stroke:var(--s300)" stroke-width="1" />

                    @foreach ($chart['xTicks'] as $tick)
                        <text x="{{ $tick['x'] }}" y="{{ $chart['bottom'] + 20 }}" text-anchor="middle" font-size="11" style="fill:var(--s500)">{{ $tick['label'] }}</text>
                    @endforeach

                    <polyline points="{{ $chart['polyline'] }}" fill="none" style="stroke:var(--a-strong)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />

                    @foreach ($chart['points'] as $dot)
                        <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="5" style="fill:var(--{{ ['high' => 'red500', 'low' => 'sky500'][$dot['status']] ?? 'green500' }});stroke:var(--card)" stroke-width="1.5">
                            <title>{{ $dot['label'] }}</title>
                        </circle>
                    @endforeach
                </svg>

                <p class="mt-2 text-xs text-slate-500">Hover over a dot to see its date and value. The green band is the normal range. Alerts are for awareness only.</p>
            </x-ui.card>

            {{-- The same numbers as text, for anyone who cannot see the chart --}}
            <x-ui.card padding="p-0" class="mt-5">
                <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">Values</h2>
                <div class="max-h-72 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($points->reverse() as $point)
                                <tr>
                                    <td class="px-5 py-2 text-slate-600">{{ $point['time']->format('d M Y, H:i') }}</td>
                                    <td class="px-5 py-2 font-medium text-slate-900">{{ $point['value'] }} {{ $range->unit }}</td>
                                    <td class="px-5 py-2">
                                        @if ($point['status'] === 'high')
                                            <x-ui.badge color="red">High</x-ui.badge>
                                        @elseif ($point['status'] === 'low')
                                            <x-ui.badge color="blue">Low</x-ui.badge>
                                        @else
                                            <x-ui.badge color="green">Normal</x-ui.badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif
    @endif
</x-app-layout>
