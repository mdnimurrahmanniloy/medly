<x-app-layout>
    @php
        $icons = ['visit' => 'clipboard', 'medicine' => 'pill', 'test' => 'flask', 'document' => 'file', 'reading' => 'activity', 'vaccination' => 'syringe', 'appointment' => 'calendar'];
        $tones = [
            'visit' => 'hue-sky', 'medicine' => 'hue-mint', 'test' => 'hue-lilac', 'document' => 'hue-peri',
            'reading' => 'hue-rose', 'vaccination' => 'hue-aqua', 'appointment' => 'hue-peach',
        ];
    @endphp

    <x-ui.page-header title="Health timeline" subtitle="Everything that happened to one family member, in date order." />

    @if ($members->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="users" title="Add a family member first" text="The timeline is built from a family member's records.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        {{-- Pick a member --}}
        <div class="mb-5 flex flex-wrap gap-2">
            @foreach ($members as $option)
                <a href="{{ route('timeline.index', ['family_member_id' => $option->id]) }}"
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
            {{-- Filters --}}
            <x-ui.card class="mb-5">
                <form method="GET" action="{{ route('timeline.index') }}">
                    <input type="hidden" name="family_member_id" value="{{ $member->id }}">

                    <div class="mb-4 flex flex-wrap gap-x-5 gap-y-2">
                        @foreach ($allTypes as $key => $label)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="types[]" value="{{ $key }}" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                       @checked(in_array($key, $types, true))>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="from" class="mb-1 block text-xs font-medium text-slate-500">From</label>
                            <x-ui.input id="from" name="from" type="date" :value="$from->toDateString()" />
                        </div>
                        <div>
                            <label for="to" class="mb-1 block text-xs font-medium text-slate-500">To</label>
                            <x-ui.input id="to" name="to" type="date" :value="$to->toDateString()" />
                        </div>
                        <x-ui.button type="submit" variant="secondary"><x-ui.icon name="search" class="h-4 w-4" /> Show</x-ui.button>
                        <x-ui.button :href="route('timeline.index', ['family_member_id' => $member->id])" variant="ghost">Reset</x-ui.button>
                    </div>
                    @error('to')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </form>
            </x-ui.card>

            @if ($eventCount === 0)
                <x-ui.card padding="p-0">
                    <x-ui.empty icon="timeline" title="Nothing in this period" text="Try a longer period or turn more kinds of event on." />
                </x-ui.card>
            @else
                <p class="mb-3 text-sm text-slate-500">{{ $eventCount }} {{ \Illuminate\Support\Str::plural('event', $eventCount) }}. Key events have a coloured outline: diagnoses, medicine changes and readings outside the normal range.</p>

                @foreach ($months as $month => $events)
                    <h2 class="mb-3 mt-6 text-xl text-slate-500">{{ $month }}</h2>

                    <ol class="relative ml-4 space-y-3 border-l-2 border-slate-200 pl-6">
                        @foreach ($events as $event)
                            <li class="relative">
                                <span class="absolute -left-[2.35rem] flex h-8 w-8 items-center justify-center rounded-full m-tint {{ $tones[$event['type']] }}">
                                    <x-ui.icon :name="$icons[$event['type']]" class="h-4 w-4" />
                                </span>

                                <a href="{{ $event['url'] }}"
                                   class="block rounded-lg border bg-white px-4 py-3 shadow-sm transition hover:border-teal-300 {{ $event['key'] ? 'border-amber-300 ring-1 ring-amber-200' : 'border-slate-200' }}">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <p class="font-medium text-slate-900">{{ $event['title'] }}</p>
                                        <div class="flex items-center gap-2">
                                            @if ($event['status'] === 'high')
                                                <x-ui.badge color="red">High</x-ui.badge>
                                            @elseif ($event['status'] === 'low')
                                                <x-ui.badge color="blue">Low</x-ui.badge>
                                            @endif
                                            @if ($event['key'])
                                                <x-ui.badge color="amber">Key event</x-ui.badge>
                                            @endif
                                            <span class="text-xs text-slate-500">{{ $event['date']->format('d M Y') }}</span>
                                        </div>
                                    </div>
                                    @if ($event['detail'])
                                        <p class="mt-0.5 text-sm text-slate-500">{{ $event['detail'] }}</p>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endforeach
            @endif
        @endif
    @endif
</x-app-layout>
