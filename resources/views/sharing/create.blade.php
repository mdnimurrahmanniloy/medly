<x-app-layout>
    <x-ui.page-header title="New sharing session" subtitle="Pick who the session is for and how long the link should work." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="A sharing session is made for one family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('sharing.store') }}">
                @csrf

                <x-ui.field label="Family member" name="family_member_id">
                    <x-ui.select id="family_member_id" name="family_member_id" required>
                        <option value="">Choose...</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected((int) old('family_member_id') === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <fieldset class="mb-4">
                    <legend class="mb-2 text-sm font-medium text-slate-700">How long should it work?</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($durations as $key => [$label, $minutes])
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm hover:border-teal-300 has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50">
                                <input type="radio" name="duration" value="{{ $key }}" class="text-teal-600 focus:ring-teal-500"
                                       @checked(old('duration', '24h') === $key)>
                                <span class="font-medium text-slate-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('duration')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <p class="mb-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
                    You get a random link and a QR code. Both stop working when the time is up, or as soon as you revoke the session.
                    Choosing exactly which records a doctor can see, and the doctor's own view, are added in a later update.
                </p>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit"><x-ui.icon name="qr" class="h-4 w-4" /> Create session</x-ui.button>
                    <x-ui.button :href="route('sharing.index')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
