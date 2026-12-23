<x-app-layout>
    <x-ui.page-header title="Add reading" subtitle="Readings outside the normal range create an alert." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="Readings belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @elseif ($ranges->isEmpty())
            <x-ui.empty icon="info" title="No reading types found" text="Ask the person who set up the site to run: php artisan db:seed --class=ReferenceRangeSeeder" />
        @else
            <form method="POST" action="{{ route('measurements.store') }}">
                @csrf

                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-ui.field label="Family member" name="family_member_id">
                        <x-ui.select id="family_member_id" name="family_member_id" required>
                            <option value="">Choose...</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((int) old('family_member_id') === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Type of reading" name="reference_range_id">
                        <x-ui.select id="reference_range_id" name="reference_range_id" required>
                            <option value="">Choose...</option>
                            @foreach ($ranges as $range)
                                <option value="{{ $range->id }}" @selected((int) old('reference_range_id') === $range->id)>{{ $range->type }} ({{ $range->unit }})</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Value" name="value">
                        <x-ui.input id="value" name="value" type="number" step="0.01" min="0" required :value="old('value')" />
                    </x-ui.field>

                    <x-ui.field label="Date and time of the reading" name="measured_at">
                        <x-ui.input id="measured_at" name="measured_at" type="datetime-local" required :max="now()->format('Y-m-d\TH:i')" :value="old('measured_at')" />
                    </x-ui.field>
                </div>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit">Save reading</x-ui.button>
                    <x-ui.button :href="route('measurements.index')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
