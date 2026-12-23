<x-app-layout>
    @php
        $next = $upcoming->first();
        $summary = $unreadAlerts > 0
            ? 'You have ' . $unreadAlerts . ' unread ' . \Illuminate\Support\Str::plural('alert', $unreadAlerts) . '.'
            : 'No unread alerts.';
        $summary .= $next
            ? ' Next appointment: ' . $next->title . ' for ' . $next->familyMember->name . ', ' . $next->appointment_at->format('l j F') . ' at ' . $next->appointment_at->format('g:i A') . '.'
            : ' No appointments coming up.';
    @endphp

    <x-ui.hero :title="'Hello, ' . \Illuminate\Support\Str::before(auth()->user()->name, ' ')" :subtitle="$summary">
        <x-ui.button :href="route('family.create')" variant="light"><x-ui.icon name="plus" class="h-4 w-4" /> Add family member</x-ui.button>
        @if (Route::has('export.create'))
            <x-ui.button :href="route('export.create')" variant="glass"><x-ui.icon name="download" class="h-4 w-4" /> Health summary</x-ui.button>
        @endif
    </x-ui.hero>

    {{-- Numbers at a glance --}}
    <div class="grid grid-cols-2 gap-x-6 gap-y-6 lg:grid-cols-4">
        <x-ui.stat label="Family members" :value="$members->count()" icon="users" :href="route('family.index')" />
        <x-ui.stat label="Active medicines" :value="$activeMedications" icon="pill" color="blue" :href="route('medications.index')" />
        <x-ui.stat label="Upcoming appointments" :value="$upcomingCount" icon="calendar" color="amber" :href="route('appointments.index')" />
        <x-ui.stat label="Unread alerts" :value="$unreadAlerts" icon="bell" :color="$unreadAlerts > 0 ? 'red' : 'green'"
                   :href="route('notifications.index')" :note="$unreadAlerts > 0 ? 'Needs your attention' : 'All clear'" />
    </div>

    {{-- Quick actions --}}
    <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ([
            ['medications', 'pill', 'Add medicine'], ['documents', 'upload', 'Upload document'], ['measurements', 'activity', 'Add reading'],
            ['appointments', 'calendar', 'Add appointment'], ['visits', 'clipboard', 'Add visit'],
        ] as [$name, $icon, $label])
            <a href="{{ route($name . '.create') }}" class="hue-{{ \App\Support\Section::hueFor($name . '.create') }} m-card flex items-center gap-3 p-3.5 text-sm text-slate-800 transition hover:bg-slate-50">
                <x-ui.icon :name="$icon" class="m-accent h-5 w-5 shrink-0" />
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        {{-- Family overview --}}
        <x-ui.card class="self-start md:col-span-2" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Your family</h2>
                <a href="{{ route('family.index') }}" class="text-sm text-teal-700 hover:underline">View all</a>
            </div>
            @if ($members->isEmpty())
                <x-ui.empty icon="users" title="No family members yet" text="Add the first person to start keeping their records.">
                    <x-ui.button :href="route('family.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add family member</x-ui.button>
                </x-ui.empty>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($members as $member)
                        <li>
                            <a href="{{ route('family.show', $member) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-slate-50">
                                <x-ui.avatar :name="$member->name" />
                                <div class="min-w-0 flex-1">
                                    <p class="break-words font-medium text-slate-900">{{ $member->name }}</p>
                                    <p class="text-sm text-slate-500">{{ $member->relationship }}, {{ $member->ageText() }}</p>
                                </div>
                                @if ($member->allergies_count > 0)
                                    <x-ui.badge color="red">{{ $member->allergies_count }} {{ \Illuminate\Support\Str::plural('allergy', $member->allergies_count) }}</x-ui.badge>
                                @endif
                                <x-ui.icon name="arrow-right" class="h-4 w-4 text-slate-400" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Alerts --}}
        <x-ui.card class="self-start md:col-span-2 xl:col-span-1" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Latest alerts</h2>
                <a href="{{ route('notifications.index') }}" class="text-sm text-teal-700 hover:underline">View all</a>
            </div>
            @forelse ($latestAlerts as $alert)
                <div class="border-b border-slate-100 px-5 py-3 last:border-0 {{ $alert->isUnread() ? 'bg-amber-50/60' : '' }}">
                    <p class="text-sm {{ $alert->isUnread() ? 'font-medium text-slate-900' : 'text-slate-600' }}">{{ $alert->message }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $alert->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <x-ui.empty icon="bell" title="No alerts" text="You will see a message here when a reading is outside the normal range." />
            @endforelse
        </x-ui.card>

        {{-- Appointments --}}
        <x-ui.card class="self-start" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Upcoming appointments</h2>
                <a href="{{ route('appointments.index') }}" class="text-sm text-teal-700 hover:underline">View all</a>
            </div>
            @forelse ($upcoming as $appointment)
                <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-3 last:border-0">
                    <div class="w-12 shrink-0 text-center">
                        <p class="m-serif text-3xl leading-none text-slate-900">{{ $appointment->appointment_at->format('d') }}</p>
                        <p class="text-xs text-slate-500">{{ $appointment->appointment_at->format('M') }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="break-words text-sm font-medium text-slate-900">{{ $appointment->title }}</p>
                        <p class="text-xs text-slate-500">{{ $appointment->familyMember->name }}, {{ $appointment->appointment_at->format('H:i') }}</p>
                    </div>
                </div>
            @empty
                <x-ui.empty icon="calendar" title="Nothing coming up" text="Add an appointment so you do not miss it.">
                    <x-ui.button :href="route('appointments.create')" size="sm">Add appointment</x-ui.button>
                </x-ui.empty>
            @endforelse
        </x-ui.card>

        {{-- Readings --}}
        <x-ui.card class="self-start" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Recent readings</h2>
                <a href="{{ route('measurements.index') }}" class="text-sm text-teal-700 hover:underline">View all</a>
            </div>
            @forelse ($recentReadings as $reading)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 last:border-0">
                    <div class="min-w-0">
                        <p class="break-words text-sm font-medium text-slate-900">{{ $reading->referenceRange->type }}</p>
                        <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::before($reading->familyMember->name, ' ') }}, {{ $reading->measured_at->format('d M') }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span class="whitespace-nowrap text-sm font-semibold text-slate-900">{{ $reading->value }} {{ $reading->referenceRange->unit }}</span>
                        @if ($reading->status === 'high')
                            <x-ui.badge color="red">High</x-ui.badge>
                        @elseif ($reading->status === 'low')
                            <x-ui.badge color="blue">Low</x-ui.badge>
                        @else
                            <x-ui.badge color="green">Normal</x-ui.badge>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty icon="activity" title="No readings yet" text="Log blood sugar, blood pressure or weight.">
                    <x-ui.button :href="route('measurements.create')" size="sm">Add reading</x-ui.button>
                </x-ui.empty>
            @endforelse
        </x-ui.card>

        {{-- Documents --}}
        <x-ui.card class="self-start" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Recent documents</h2>
                <a href="{{ route('documents.index') }}" class="text-sm text-teal-700 hover:underline">View all</a>
            </div>
            @forelse ($recentDocuments as $document)
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3 last:border-0">
                    <span class="m-accent flex h-9 w-6 items-center">
                        <x-ui.icon name="file" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="break-words text-sm font-medium text-slate-900">{{ $document->title }}</p>
                        <p class="text-xs text-slate-500">{{ $document->familyMember->name }}, {{ $document->type }}, {{ $document->document_date->format('d M Y') }}</p>
                    </div>
                </div>
            @empty
                <x-ui.empty icon="file" title="No documents yet" text="Upload a prescription or a test report.">
                    <x-ui.button :href="route('documents.create')" size="sm">Upload document</x-ui.button>
                </x-ui.empty>
            @endforelse
        </x-ui.card>
    </div>
    @if ($shared->isNotEmpty())
        <x-ui.card class="mt-6" padding="p-0">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Shared with me</h2>
                <a href="{{ route('caregivers.index') }}" class="text-sm text-teal-700 hover:underline">Manage</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($shared as $member)
                    @php($access = $member->caregiverAccesses->first())
                    <li>
                        <a href="{{ route('family.show', $member) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-slate-50">
                            <x-ui.avatar :name="$member->name" />
                            <div class="min-w-0 flex-1">
                                <p class="break-words font-medium text-slate-900">{{ $member->name }}</p>
                                <p class="text-sm text-slate-500">Shared by {{ $member->user->name }}</p>
                            </div>
                            <x-ui.badge :color="$access->canEdit() ? 'teal' : 'slate'">{{ $access->permissionLabel() }}</x-ui.badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</x-app-layout>
