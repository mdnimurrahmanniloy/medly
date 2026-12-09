@csrf

<x-ui.field label="Family member" name="family_member_id">
    <x-ui.select id="family_member_id" name="family_member_id" required>
        <option value="">Choose...</option>
        @foreach ($members as $member)
            <option value="{{ $member->id }}" @selected((int) old('family_member_id', $medication->family_member_id ?? 0) === $member->id)>{{ $member->name }}</option>
        @endforeach
    </x-ui.select>
</x-ui.field>

<div class="grid gap-x-4 sm:grid-cols-2">
    <x-ui.field label="Medicine name" name="name">
        <x-ui.input id="name" name="name" type="text" required :value="old('name', $medication->name ?? '')" />
    </x-ui.field>

    <x-ui.field label="Dose" name="dose" hint="For example: 500 mg twice a day.">
        <x-ui.input id="dose" name="dose" type="text" :value="old('dose', $medication->dose ?? '')" />
    </x-ui.field>

    <x-ui.field label="Start date" name="start_date">
        <x-ui.input id="start_date" name="start_date" type="date" required
                    :value="old('start_date', isset($medication) ? $medication->start_date->format('Y-m-d') : '')" />
    </x-ui.field>

    <x-ui.field label="End date (optional)" name="end_date">
        <x-ui.input id="end_date" name="end_date" type="date"
                    :value="old('end_date', isset($medication) && $medication->end_date ? $medication->end_date->format('Y-m-d') : '')" />
    </x-ui.field>
</div>

<x-ui.field label="Drug class (optional)" name="drug_class_id" hint="Used to warn if this medicine is in a class the person is allergic to.">
    <x-ui.select id="drug_class_id" name="drug_class_id">
        <option value="">Not sure</option>
        @foreach ($drugClasses as $class)
            <option value="{{ $class->id }}" @selected((int) old('drug_class_id', $medication->drug_class_id ?? 0) === $class->id)>{{ $class->name }}</option>
        @endforeach
    </x-ui.select>
</x-ui.field>

<x-ui.field label="Prescribed by" name="prescriber">
    <x-ui.input id="prescriber" name="prescriber" type="text" :value="old('prescriber', $medication->prescriber ?? '')" />
</x-ui.field>

<div class="flex items-center gap-3">
    <x-ui.button type="submit">Save</x-ui.button>
    <x-ui.button :href="route('medications.index')" variant="ghost">Cancel</x-ui.button>
</div>
