<x-app-layout>
    <x-ui.page-header title="Health summary" subtitle="Download a PDF of a family member's records for a period, to share with a doctor." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="A summary is made for one family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('export.generate') }}">
                @csrf

                <x-ui.field label="Family member" name="family_member_id">
                    <x-ui.select id="family_member_id" name="family_member_id" required>
                        <option value="">Choose...</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected((int) old('family_member_id', request('family_member_id')) === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-ui.field label="From" name="from">
                        <x-ui.input id="from" name="from" type="date" required :value="old('from', now()->subYear()->toDateString())" />
                    </x-ui.field>
                    <x-ui.field label="To" name="to">
                        <x-ui.input id="to" name="to" type="date" required :value="old('to', now()->toDateString())" />
                    </x-ui.field>
                </div>

                <fieldset class="mb-4">
                    <legend class="mb-2 text-sm font-medium text-slate-700">Include</legend>
                    @foreach ($sections as $key => $label)
                        <label class="mb-2 flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="sections[]" value="{{ $key }}" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                   @checked(in_array($key, old('sections', array_keys($sections)), true))>
                            {{ $label }}
                        </label>
                    @endforeach
                    @error('sections')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit"><x-ui.icon name="download" class="h-4 w-4" /> Download PDF</x-ui.button>
                    <x-ui.button :href="route('dashboard')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>

    <p class="mt-3 max-w-2xl text-xs text-slate-500">
        The summary is made from what you have recorded in Medly. Each download is written to your activity log.
    </p>
</x-app-layout>
