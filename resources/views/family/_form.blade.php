@csrf

<x-ui.field label="Full name" name="name">
    <x-ui.input id="name" name="name" type="text" required :value="old('name', $member->name ?? '')" />
</x-ui.field>

<div class="grid gap-x-4 sm:grid-cols-2">
    <x-ui.field label="Relationship to you" name="relationship" hint="For example: Mother, Son, Myself.">
        <x-ui.input id="relationship" name="relationship" type="text" required :value="old('relationship', $member->relationship ?? '')" />
    </x-ui.field>

    <x-ui.field label="Date of birth" name="date_of_birth">
        <x-ui.input id="date_of_birth" name="date_of_birth" type="date" required :max="now()->toDateString()"
                    :value="old('date_of_birth', isset($member) ? $member->date_of_birth->format('Y-m-d') : '')" />
    </x-ui.field>
</div>

<div class="mt-2 flex items-center gap-3">
    <x-ui.button type="submit">Save</x-ui.button>
    <x-ui.button :href="route('family.index')" variant="ghost">Cancel</x-ui.button>
</div>
