<x-app-layout>
    @php
        $statusBadge = [
            'given' => ['green', 'Given'],
            'overdue' => ['red', 'Overdue'],
            'due' => ['amber', 'Due now'],
            'upcoming' => ['slate', 'Upcoming'],
        ];
    @endphp

    <x-ui.page-header title="Vaccinations" subtitle="A vaccine schedule for each family member, with what is given, due or overdue." />

    @if ($members->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="users" title="Add a family member first" text="Vaccinations are tracked for each family member.">
                <x-ui.button :href="route('family.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add family member</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        {{-- Pick a member --}}
        <div class="mb-5 flex flex-wrap gap-2">
            @foreach ($members as $option)
                <a href="{{ route('vaccinations.index', ['family_member_id' => $option->id]) }}"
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
            <div class="mb-5 grid gap-4 sm:grid-cols-4">
                <x-ui.stat label="Given" :value="$summary['given']" icon="check" color="green" />
                <x-ui.stat label="Due now" :value="$summary['due']" icon="clock" color="amber" />
                <x-ui.stat label="Overdue" :value="$summary['overdue']" icon="warning" color="red" />
                <x-ui.stat label="Upcoming" :value="$summary['upcoming']" icon="calendar" color="slate" />
            </div>

            <x-ui.card padding="p-0">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">{{ $member->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $member->date_of_birth->age }} years old</p>
                </div>

                @if ($rows->isEmpty())
                    <x-ui.empty icon="syringe" title="No vaccines in the list"
                                text="Ask the person who set up the site to run: php artisan db:seed --class=VaccineSeeder" />
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left font-medium">Vaccine</th>
                                    <th class="px-5 py-3 text-left font-medium">Due at</th>
                                    <th class="px-5 py-3 text-left font-medium">Status</th>
                                    <th class="px-5 py-3 text-left font-medium">Given on</th>
                                    <th class="px-5 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    <tr class="align-top hover:bg-slate-50">
                                        <td class="px-5 py-3 font-medium text-slate-900">{{ $row->vaccine->name }}</td>
                                        <td class="px-5 py-3 text-slate-600">{{ $row->vaccine->dueAgeText() }}</td>
                                        <td class="px-5 py-3">
                                            <x-ui.badge :color="$statusBadge[$row->status][0]">{{ $statusBadge[$row->status][1] }}</x-ui.badge>
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">
                                            @if ($row->record)
                                                {{ $row->record->date_given->format('d M Y') }}
                                                @if ($row->record->notes)
                                                    <p class="text-xs text-slate-500">{{ $row->record->notes }}</p>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            @if ($row->record)
                                                <form method="POST" action="{{ route('vaccinations.destroy', $row->record) }}"
                                                      onsubmit="return confirm('Remove this recorded dose?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="danger" size="sm">Undo</x-ui.button>
                                                </form>
                                            @else
                                                <details class="text-left">
                                                    <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                                        Mark as given
                                                    </summary>
                                                    <form method="POST" action="{{ route('vaccinations.store') }}" class="mt-2 w-60 space-y-2 rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                                                        @csrf
                                                        <input type="hidden" name="family_member_id" value="{{ $member->id }}">
                                                        <input type="hidden" name="vaccine_id" value="{{ $row->vaccine->id }}">
                                                        <x-ui.input name="date_given" type="date" required :max="now()->toDateString()" :value="now()->toDateString()" />
                                                        <x-ui.input name="notes" type="text" placeholder="Notes (optional)" />
                                                        <x-ui.button type="submit" size="sm" class="w-full">Save</x-ui.button>
                                                    </form>
                                                </details>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <p class="mt-3 text-xs text-slate-500">
                This is a sample schedule for awareness only. Check the official national schedule and ask a doctor.
            </p>
        @endif
    @endif
</x-app-layout>
