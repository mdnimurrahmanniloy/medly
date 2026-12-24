<x-app-layout>
    @php
        $badge = [
            'upcoming' => ['slate', 'Later today'],
            'due' => ['amber', 'Due now'],
            'passed' => ['teal', 'Earlier today'],
        ];
    @endphp

    <x-ui.page-header title="Medicine reminders" subtitle="Set the times each medicine is taken. An alert is created when a dose is due.">
        <form method="POST" action="{{ route('reminders.run') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary"><x-ui.icon name="alarm" class="h-4 w-4" /> Check reminders now</x-ui.button>
        </form>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Today's doses --}}
        <x-ui.card padding="p-0" class="lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Today's doses</h2>
                <x-ui.badge color="teal">{{ $doses->count() }}</x-ui.badge>
            </div>

            @forelse ($doses as $dose)
                @php($state = $dose->todayStatus())
                <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-3 last:border-0 {{ $state === 'due' ? 'bg-amber-50/60' : '' }}">
                    <div class="w-[4.75rem] shrink-0 whitespace-nowrap">
                        <p class="text-base font-semibold text-slate-900">{{ $dose->timeText() }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm font-medium text-slate-900">{{ $dose->medication->name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $dose->medication->familyMember->name }}{{ $dose->medication->dose ? ', ' . $dose->medication->dose : '' }}
                        </p>
                    </div>
                    @php($log = $dose->logs->first())
                    <div class="flex flex-col items-end gap-1.5">
                        @if ($log)
                            <x-ui.badge :color="$log->status === 'taken' ? 'green' : 'red'">{{ $log->status === 'taken' ? 'Taken' : 'Missed' }}</x-ui.badge>
                        @else
                            <x-ui.badge :color="$badge[$state][0]">{{ $badge[$state][1] }}</x-ui.badge>
                        @endif

                        @if ($dose->medication->familyMember->canEdit(auth()->user()))
                            <div class="flex gap-1">
                                <form method="POST" action="{{ route('reminders.log', $dose) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="taken">
                                    <x-ui.button type="submit" variant="success" size="sm">Taken</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('reminders.log', $dose) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="missed">
                                    <x-ui.button type="submit" variant="danger" size="sm">Missed</x-ui.button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty icon="alarm" title="No doses today" text="Add dose times on the right and they will show here." />
            @endforelse
        </x-ui.card>

        {{-- Dose times per medicine --}}
        <x-ui.card padding="p-0" class="lg:col-span-3">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Dose times</h2>
            </div>

            @forelse ($medicines as $medicine)
                <div class="border-b border-slate-100 px-5 py-4 last:border-0">
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :name="$medicine->familyMember->name" size="sm" />
                        <div class="min-w-0">
                            <p class="break-words text-sm font-medium text-slate-900">{{ $medicine->name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $medicine->familyMember->name }}@if ($medicine->dose), {{ $medicine->dose }}@endif
                            </p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @foreach ($medicine->reminders->sortBy('dose_time') as $reminder)
                            <span class="inline-flex items-center gap-1 rounded-full bg-teal-50 py-1 pl-3 pr-1 text-sm font-medium text-teal-700 ring-1 ring-inset ring-teal-200">
                                {{ $reminder->timeText() }}
                                @if ($medicine->familyMember->canEdit(auth()->user()))
                                <form method="POST" action="{{ route('reminders.destroy', $reminder) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full p-1 hover:bg-teal-100" aria-label="Remove {{ $reminder->timeText() }}">
                                        <x-ui.icon name="x" class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                @endif
                            </span>
                        @endforeach

                        @if ($medicine->familyMember->canEdit(auth()->user()))
                            <form method="POST" action="{{ route('reminders.store') }}" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="medication_id" value="{{ $medicine->id }}">
                            <x-ui.input name="dose_time" type="time" required class="!w-32 !py-1.5" aria-label="Dose time" />
                            <x-ui.button type="submit" size="sm"><x-ui.icon name="plus" class="h-4 w-4" /> Add time</x-ui.button>
                        </form>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty icon="pill" title="No active medicines" text="Add a medicine first, then set the times it is taken.">
                    <x-ui.button :href="route('medications.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add medicine</x-ui.button>
                </x-ui.empty>
            @endforelse
        </x-ui.card>
    </div>

    <p class="mt-4 text-xs text-slate-500">
        Alerts are created automatically about once a minute while the scheduler is running, and appear under Alerts. Each dose is announced once a day.
    </p>
</x-app-layout>
