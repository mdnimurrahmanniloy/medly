@csrf

<div class="grid gap-x-4 sm:grid-cols-2">
    <x-ui.field label="Family member" name="family_member_id">
        <x-ui.select id="family_member_id" name="family_member_id" required>
            <option value="">Choose...</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((int) old('family_member_id', $appointment->family_member_id ?? 0) === $member->id)>{{ $member->name }}</option>
            @endforeach
        </x-ui.select>
    </x-ui.field>

    <x-ui.field label="Date and time" name="appointment_at">
        <x-ui.input id="appointment_at" name="appointment_at" type="datetime-local" required
                    :value="old('appointment_at', isset($appointment) ? $appointment->appointment_at->format('Y-m-d\TH:i') : '')" />
    </x-ui.field>
</div>

<x-ui.field label="Title" name="title" hint="For example: Dental check-up.">
    <x-ui.input id="title" name="title" type="text" required :value="old('title', $appointment->title ?? '')" />
</x-ui.field>

<x-ui.field label="Location" name="location">
    <x-ui.input id="location" name="location" type="text" :value="old('location', $appointment->location ?? '')" />
</x-ui.field>

<x-ui.field label="Notes" name="notes">
    <x-ui.textarea id="notes" name="notes" rows="3">{{ old('notes', $appointment->notes ?? '') }}</x-ui.textarea>
</x-ui.field>

<div class="flex items-center gap-3">
    <x-ui.button type="submit">Save</x-ui.button>
    <x-ui.button :href="route('appointments.index')" variant="ghost">Cancel</x-ui.button>
</div>
