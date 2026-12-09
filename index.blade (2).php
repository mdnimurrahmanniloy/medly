<x-app-layout>
    <x-ui.page-header title="Doctor visits" subtitle="A history of visits for everyone in your family.">
        <x-ui.button :href="route('visits.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add visit</x-ui.button>
    </x-ui.page-header>

    <x-ui.card padding="p-0">
        @if ($visits->isEmpty())
            <x-ui.empty icon="clipboard" title="No visits recorded yet" text="Record a doctor visit to keep the diagnosis and notes.">
                <x-ui.button :href="route('visits.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add visit</x-ui.button>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Date</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Doctor</th>
                            <th class="px-5 py-3 text-left font-medium">Diagnosis and notes</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($visits as $visit)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-900">{{ $visit->visit_date->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-2">
                                        <x-ui.avatar :name="$visit->familyMember->name" size="sm" />
                                        {{ $visit->familyMember->name }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">{{ $visit->doctor_name }}</td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-800">{{ $visit->diagnosis ?? '-' }}</p>
                                    @if ($visit->notes)
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $visit->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($visit->isClosed())
                                        <x-ui.badge>Closed</x-ui.badge>
                                    @else
                                        <x-ui.badge color="teal">Open</x-ui.badge>
                                    @endif
                                    @if ($visit->pending_tests_count > 0)
                                        <p class="mt-1">
                                            <a href="{{ route('tests.index', ['family_member_id' => $visit->family_member_id, 'status' => 'pending']) }}">
                                                <x-ui.badge color="amber">{{ $visit->pending_tests_count }} {{ \Illuminate\Support\Str::plural('test', $visit->pending_tests_count) }} pending</x-ui.badge>
                                            </a>
                                        </p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        @if (! $visit->isClosed())
                                            <x-ui.button :href="route('tests.create', ['visit_id' => $visit->id])" variant="ghost" size="sm"><x-ui.icon name="flask" class="h-4 w-4" /> Add test</x-ui.button>
                                            <form method="POST" action="{{ route('visits.close', $visit) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="success" size="sm">Close visit</x-ui.button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('visits.reopen', $visit) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="secondary" size="sm">Reopen</x-ui.button>
                                            </form>
                                        @endif
                                        <x-ui.button :href="route('visits.edit', $visit)" variant="secondary" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit</x-ui.button>
                                        <form method="POST" action="{{ route('visits.destroy', $visit) }}" onsubmit="return confirm('Delete this visit and its tests?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete visit"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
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

    <p class="mt-3 text-xs text-slate-500">A visit can be closed once all of its tests are received or dismissed.</p>
</x-app-layout>
