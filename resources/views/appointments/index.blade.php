<x-app-layout>
    <x-ui.page-header title="Appointments" subtitle="Upcoming and past appointments for your family.">
        <x-ui.button :href="route('appointments.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add appointment</x-ui.button>
    </x-ui.page-header>

    @foreach ([['Upcoming', $upcoming, false], ['Past', $past, true]] as [$heading, $list, $isPast])
        <x-ui.card padding="p-0" class="mb-6">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">{{ $heading }}</h2>
                <x-ui.badge :color="$isPast ? 'slate' : 'teal'">{{ $list->count() }}</x-ui.badge>
            </div>

            @forelse ($list as $appointment)
                <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-4 last:border-0 ">
                    <div class="w-14 shrink-0 text-center">
                        <p class="m-serif text-4xl leading-none text-slate-900">{{ $appointment->appointment_at->format('d') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $appointment->appointment_at->format('M Y') }}</p>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-slate-900">{{ $appointment->title }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-x-3 text-sm text-slate-500">
                            <span>{{ $appointment->familyMember->name }}</span>
                            <span class="flex items-center gap-1"><x-ui.icon name="clock" class="h-4 w-4" /> {{ $appointment->appointment_at->format('H:i') }}</span>
                            @if ($appointment->location)
                                <span>{{ $appointment->location }}</span>
                            @endif
                        </p>
                        @if ($appointment->notes)
                            <p class="mt-1 text-xs text-slate-500">{{ $appointment->notes }}</p>
                        @endif
                    </div>

                    <div class="flex shrink-0 gap-2">
                        <x-ui.button :href="route('appointments.edit', $appointment)" variant="secondary" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit</x-ui.button>
                        <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" onsubmit="return confirm('Delete this appointment?')">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete appointment"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
                        </form>
                    </div>
                </div>
            @empty
                <x-ui.empty icon="calendar" :title="$isPast ? 'No past appointments' : 'No upcoming appointments'" />
            @endforelse
        </x-ui.card>
    @endforeach
</x-app-layout>
