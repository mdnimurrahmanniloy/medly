<x-app-layout>
    @php($profile = $member->healthProfile)

    <x-ui.page-header title="Health profile" :subtitle="$member->name">
        <x-ui.button :href="route('family.show', $member)" variant="secondary"><x-ui.icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back to {{ $member->name }}</x-ui.button>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Basic details --}}
        <x-ui.card class="lg:col-span-2">
            <h2 class="mb-4 font-semibold text-slate-900">Basic details</h2>
            <form method="POST" action="{{ route('health.update', $member) }}">
                @csrf
                @method('PUT')

                <div class="grid gap-x-4 sm:grid-cols-3">
                    <x-ui.field label="Blood group" name="blood_group">
                        <x-ui.select id="blood_group" name="blood_group">
                            <option value="">Not set</option>
                            @foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $group)
                                <option value="{{ $group }}" @selected(old('blood_group', $profile->blood_group ?? '') === $group)>{{ $group }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Emergency contact name" name="emergency_contact_name">
                        <x-ui.input id="emergency_contact_name" name="emergency_contact_name" type="text"
                                    :value="old('emergency_contact_name', $profile->emergency_contact_name ?? '')" />
                    </x-ui.field>

                    <x-ui.field label="Emergency contact phone" name="emergency_contact_phone">
                        <x-ui.input id="emergency_contact_phone" name="emergency_contact_phone" type="text"
                                    :value="old('emergency_contact_phone', $profile->emergency_contact_phone ?? '')" />
                    </x-ui.field>
                </div>

                <x-ui.button type="submit">Save details</x-ui.button>
            </form>
        </x-ui.card>

        {{-- Allergies --}}
        <x-ui.card>
            <h2 class="font-semibold text-slate-900">Allergies</h2>
            <p class="mb-3 text-sm text-slate-500">Medicines are checked against this list.</p>

            <div class="mb-4 flex flex-wrap gap-2">
                @forelse ($member->allergies as $allergy)
                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 py-1 pl-3 pr-1 text-sm text-red-700 ring-1 ring-inset ring-red-200">
                        {{ $allergy->name }}@if ($allergy->drugClass) <span class="text-xs opacity-70">({{ $allergy->drugClass->name }})</span>@endif
                        <form method="POST" action="{{ route('allergies.destroy', $allergy) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full p-1 hover:bg-red-100" aria-label="Remove {{ $allergy->name }}">
                                <x-ui.icon name="x" class="h-3.5 w-3.5" />
                            </button>
                        </form>
                    </span>
                @empty
                    <p class="text-sm text-slate-500">No allergies recorded.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('allergies.store', $member) }}" class="space-y-2">
                @csrf
                <x-ui.input name="name" type="text" required placeholder="Add an allergy, for example Penicillin" />
                <div class="flex gap-2">
                    <x-ui.select name="drug_class_id">
                        <option value="">Drug class (optional)</option>
                        @foreach ($drugClasses as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.button type="submit">Add</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Conditions --}}
        <x-ui.card>
            <h2 class="font-semibold text-slate-900">Conditions</h2>
            <p class="mb-3 text-sm text-slate-500">Long-term health conditions.</p>

            <div class="mb-4 flex flex-wrap gap-2">
                @forelse ($member->conditions as $condition)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 py-1 pl-3 pr-1 text-sm text-amber-800 ring-1 ring-inset ring-amber-200">
                        {{ $condition->name }}
                        <form method="POST" action="{{ route('conditions.destroy', $condition) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full p-1 hover:bg-amber-100" aria-label="Remove {{ $condition->name }}">
                                <x-ui.icon name="x" class="h-3.5 w-3.5" />
                            </button>
                        </form>
                    </span>
                @empty
                    <p class="text-sm text-slate-500">No conditions recorded.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('conditions.store', $member) }}" class="flex gap-2">
                @csrf
                <x-ui.input name="name" type="text" required placeholder="Add a condition, for example Asthma" />
                <x-ui.button type="submit">Add</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
