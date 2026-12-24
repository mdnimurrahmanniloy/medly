<x-app-layout>
    @php($profile = $member->healthProfile)
    @php($permission = $member->permissionFor(auth()->user()))

    @if ($permission !== 'owner')
        <div class="mb-5 flex items-start gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <x-ui.icon name="eye" class="mt-0.5 h-5 w-5 shrink-0" />
            <p>You are looking at {{ $member->name }} as a caregiver ({{ $permission === 'edit' ? 'you may view and edit' : 'view only' }}). {{ $member->user->name }} shared this with you.</p>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <x-ui.avatar :name="$member->name" size="lg" />
            <div>
                <h1 class="text-4xl leading-tight sm:text-5xl text-slate-900">{{ $member->name }}</h1>
                <p class="text-sm text-slate-500">
                    {{ $member->relationship }}, {{ $member->ageText() }} (born {{ $member->date_of_birth->format('d M Y') }})
                </p>
            </div>
        </div>
        <div class="flex gap-2">
            @if ($member->isOwnedBy(auth()->user()))
                <x-ui.button :href="route('family.edit', $member)" variant="secondary"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit details</x-ui.button>
            @endif
            <x-ui.button :href="$permission === 'owner' ? route('family.index') : route('caregivers.index')" variant="ghost">Back</x-ui.button>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Health profile --}}
        <x-ui.card class="lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="font-semibold text-slate-900">Health profile</h2>
                @if ($member->canEdit(auth()->user()))
                    <x-ui.button :href="route('health.edit', $member)" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit health profile</x-ui.button>
                @endif
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-400">Blood group</dt>
                    <dd class="mt-1">
                        @if ($profile && $profile->blood_group)
                            <x-ui.badge color="red">{{ $profile->blood_group }}</x-ui.badge>
                        @else
                            <span class="text-sm text-slate-500">Not set</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Emergency contact</dt>
                    <dd class="mt-1 text-sm text-slate-800">
                        @if ($profile && $profile->emergency_contact_name)
                            {{ $profile->emergency_contact_name }}
                            @if ($profile->emergency_contact_phone)
                                <span class="text-slate-500">({{ $profile->emergency_contact_phone }})</span>
                            @endif
                        @else
                            <span class="text-slate-500">Not set</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Allergies</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($member->allergies as $allergy)
                            <x-ui.badge color="red">{{ $allergy->name }}</x-ui.badge>
                        @empty
                            <span class="text-sm text-slate-500">None recorded</span>
                        @endforelse
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-400">Conditions</dt>
                    <dd class="mt-1 flex flex-wrap gap-1.5">
                        @forelse ($member->conditions as $condition)
                            <x-ui.badge color="amber">{{ $condition->name }}</x-ui.badge>
                        @empty
                            <span class="text-sm text-slate-500">None recorded</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        {{-- Records overview --}}
        <x-ui.card padding="p-0">
            <h2 class="border-b border-slate-100 px-5 py-4 font-semibold text-slate-900">Records</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                <li>
                    <a href="{{ route('medications.index', ['family_member_id' => $member->id]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="pill" class="h-5 w-5 text-slate-400" /> Medicines</span>
                        <x-ui.badge>{{ $member->medications_count }}</x-ui.badge>
                    </a>
                </li>
                <li>
                    <a href="{{ route('documents.index', ['family_member_id' => $member->id]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="file" class="h-5 w-5 text-slate-400" /> Documents</span>
                        <x-ui.badge>{{ $member->medical_documents_count }}</x-ui.badge>
                    </a>
                </li>
                <li>
                    <a href="{{ route('measurements.index', ['family_member_id' => $member->id]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="activity" class="h-5 w-5 text-slate-400" /> Readings</span>
                        <x-ui.badge>{{ $member->measurements_count }}</x-ui.badge>
                    </a>
                </li>
                <li>
                    <a href="{{ route('visits.index') }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="clipboard" class="h-5 w-5 text-slate-400" /> Visits</span>
                        <x-ui.badge>{{ $member->visits_count }}</x-ui.badge>
                    </a>
                </li>
                <li>
                    <a href="{{ route('appointments.index') }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="calendar" class="h-5 w-5 text-slate-400" /> Appointments</span>
                        <x-ui.badge>{{ $member->appointments_count }}</x-ui.badge>
                    </a>
                </li>
                <li>
                    <a href="{{ route('vaccinations.index', ['family_member_id' => $member->id]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                        <span class="flex items-center gap-3 text-slate-700"><x-ui.icon name="syringe" class="h-5 w-5 text-slate-400" /> Vaccinations</span>
                        <x-ui.badge>{{ $member->vaccination_records_count }}</x-ui.badge>
                    </a>
                </li>
            </ul>
        </x-ui.card>
    </div>
</x-app-layout>
