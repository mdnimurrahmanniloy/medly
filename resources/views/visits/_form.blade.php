@csrf

<div class="grid gap-x-4 sm:grid-cols-2">
    <x-ui.field label="Family member" name="family_member_id">
        <x-ui.select id="family_member_id" name="family_member_id" required>
            <option value="">Choose...</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) old('family_member_id', $visit->family_member_id ?? 0) === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>

    <x-ui.field label="Visit date" name="visit_date">
        <x-ui.input id="visit_date" name="visit_date" type="date" required :max="now()->toDateString()"
                    :value="old('visit_date', isset($visit) ? $visit->visit_date->format('Y-m-d') : '')" />
    </x-ui.field>
</div>

<x-ui.field label="Doctor name" name="doctor_name">
    <x-ui.input id="doctor_name" name="doctor_name" type="text" required :value="old('doctor_name', $visit->doctor_name ?? '')" />
</x-ui.field>

<x-ui.field label="Diagnosis" name="diagnosis">
    <x-ui.input id="diagnosis" name="diagnosis" type="text" :value="old('diagnosis', $visit->diagnosis ?? '')" />
</x-ui.field>

<x-ui.field label="Notes" name="notes" hint="Advice, tests asked for, or anything to remember.">
    <x-ui.textarea id="notes" name="notes" rows="4">{{ old('notes', $visit->notes ?? '') }}</x-ui.textarea>
</x-ui.field>

<div class="flex items-center gap-3">
    <x-ui.button type="submit">Save</x-ui.button>
    <x-ui.button :href="route('visits.index')" variant="ghost">Cancel</x-ui.button>
</div>
