<x-app-layout>
    <x-ui.page-header title="Add test" subtitle="Record a test the doctor asked for, so you remember to collect the report." />

    <x-ui.card class="max-w-2xl">
        @if ($visits->isEmpty())
            <x-ui.empty icon="clipboard" title="You need an open visit first" text="A test is added to a doctor visit. Closed visits are not listed.">
                <x-ui.button :href="route('visits.create')">Add visit</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('tests.store') }}">
                @csrf

                <x-ui.field label="Visit" name="visit_id">
                    <x-ui.select id="visit_id" name="visit_id" required>
                        <option value="">Choose...</option>
                        @foreach ($visits as $visit)
                            <option value="{{ $visit->id }}" @selected((int) old('visit_id', $selectedVisit) === $visit->id)>
                                {{ $visit->familyMember->name }}, {{ $visit->doctor_name }}, {{ $visit->visit_date->format('d M Y') }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field label="Test" name="test_name" hint="For example: Blood sugar, Chest X-ray.">
                    <x-ui.input id="test_name" name="test_name" type="text" required :value="old('test_name')" />
                </x-ui.field>

                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-ui.field label="Ordered on" name="ordered_date">
                        <x-ui.input id="ordered_date" name="ordered_date" type="date" required :max="now()->toDateString()" :value="old('ordered_date', now()->toDateString())" />
                    </x-ui.field>

                    <x-ui.field label="Report expected on" name="expected_date">
                        <x-ui.input id="expected_date" name="expected_date" type="date" required :value="old('expected_date')" />
                    </x-ui.field>
                </div>

                <x-ui.field label="Notes" name="notes">
                    <x-ui.input id="notes" name="notes" type="text" :value="old('notes')" />
                </x-ui.field>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit">Save test</x-ui.button>
                    <x-ui.button :href="route('tests.index')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
