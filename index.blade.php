<x-app-layout>
    @php
        $badge = [
            'overdue' => ['red', 'Overdue'],
            'pending' => ['amber', 'Waiting for report'],
            'received' => ['green', 'Received'],
            'dismissed' => ['slate', 'Dismissed'],
        ];
    @endphp

    <x-ui.page-header title="Test reports" subtitle="Tests the doctor asked for, and whether the report has arrived.">
        <x-ui.button :href="route('tests.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add test</x-ui.button>
    </x-ui.page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Waiting for report" :value="$counts['pending']" icon="clock" color="amber" />
        <x-ui.stat label="Overdue" :value="$counts['overdue']" icon="warning" :color="$counts['overdue'] > 0 ? 'red' : 'green'" />
        <x-ui.stat label="Received" :value="$counts['received']" icon="check" color="green" />
    </div>

    <form method="GET" action="{{ route('tests.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <x-ui.select name="family_member_id" class="!w-52">
            <option value="">All family members</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="status" class="!w-48">
            <option value="">Any status</option>
            @foreach (['pending' => 'Waiting for report', 'overdue' => 'Overdue', 'received' => 'Received', 'dismissed' => 'Dismissed'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
        @if (request('family_member_id') || request('status'))
            <x-ui.button :href="route('tests.index')" variant="ghost">Clear</x-ui.button>
        @endif
    </form>

    <x-ui.card padding="p-0">
        @if ($tests->isEmpty())
            <x-ui.empty icon="flask" title="No tests found" text="Add a test the doctor asked for at a visit, and mark it received when the report arrives.">
                <x-ui.button :href="route('tests.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add test</x-ui.button>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Test</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Ordered</th>
                            <th class="px-5 py-3 text-left font-medium">Report expected</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tests as $test)
                            @php($state = $test->displayStatus())
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $test->test_name }}</p>
                                    <p class="text-xs text-slate-500">Visit: {{ $test->visit->doctor_name }}, {{ $test->visit->visit_date->format('d M Y') }}</p>
                                    @if ($test->notes)
                                        <p class="text-xs text-slate-500">{{ $test->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">{{ $test->familyMember->name }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $test->ordered_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $test->expected_date->format('d M Y') }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :color="$badge[$state][0]">{{ $badge[$state][1] }}</x-ui.badge>
                                    @if ($test->status === 'received')
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $test->received_at ? $test->received_at->format('d M Y') : '' }}
                                            @if ($test->document)
                                                , <a class="text-teal-700 hover:underline" target="_blank" href="{{ route('documents.view', $test->document) }}">{{ $test->document->title }}</a>
                                            @endif
                                        </p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        @if ($test->isPending())
                                            <x-ui.button :href="route('tests.receive', $test)" variant="success" size="sm"><x-ui.icon name="check" class="h-4 w-4" /> Received</x-ui.button>
                                            <form method="POST" action="{{ route('tests.dismiss', $test) }}" onsubmit="return confirm('Dismiss this test? It will no longer count as pending.')">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="secondary" size="sm">Dismiss</x-ui.button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('tests.destroy', $test) }}" onsubmit="return confirm('Delete this test?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete test"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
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
