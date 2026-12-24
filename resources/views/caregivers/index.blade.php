<x-app-layout>
    <x-ui.page-header title="Caregivers" subtitle="Let a trusted person look after a family member's records with you." />

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Give access --}}
        <x-ui.card class="lg:col-span-2">
            <h2 class="font-semibold text-slate-900">Give someone access</h2>
            <p class="mb-4 mt-1 text-sm text-slate-500">They need a Medly account. You choose what they may do.</p>

            @if ($members->isEmpty())
                <p class="text-sm text-slate-500">Add a family member first.</p>
            @else
                <form method="POST" action="{{ route('caregivers.store') }}">
                    @csrf

                    <x-ui.field label="Family member" name="family_member_id">
                        <x-ui.select id="family_member_id" name="family_member_id" required>
                            <option value="">Choose...</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((int) old('family_member_id') === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Their email" name="email">
                        <x-ui.input id="email" name="email" type="email" required :value="old('email')" placeholder="name@example.com" />
                    </x-ui.field>

                    <fieldset class="mb-4">
                        <legend class="mb-2 text-sm font-medium text-slate-700">What may they do?</legend>
                        @foreach (\App\Models\CaregiverAccess::PERMISSIONS as $value => $label)
                            <label class="mb-2 flex items-center gap-2 text-sm text-slate-700">
                                <input type="radio" name="permission" value="{{ $value }}" class="text-teal-600 focus:ring-teal-500"
                                       @checked(old('permission', 'view') === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </fieldset>

                    <x-ui.button type="submit"><x-ui.icon name="plus" class="h-4 w-4" /> Give access</x-ui.button>
                </form>
            @endif
        </x-ui.card>

        {{-- People who have access --}}
        <div class="space-y-4 lg:col-span-3">
            <h2 class="font-semibold text-slate-900">Who can see my family</h2>

            @forelse ($members as $member)
                <x-ui.card padding="p-0">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3">
                        <x-ui.avatar :name="$member->name" size="sm" />
                        <p class="font-medium text-slate-900">{{ $member->name }}</p>
                        <x-ui.badge class="ml-auto">{{ $member->caregiverAccesses->count() }} {{ \Illuminate\Support\Str::plural('caregiver', $member->caregiverAccesses->count()) }}</x-ui.badge>
                    </div>

                    @forelse ($member->caregiverAccesses as $access)
                        <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-3 last:border-0">
                            <div class="min-w-0 grow basis-40">
                                <p class="break-words text-sm font-medium text-slate-900">{{ $access->caregiver->name }}</p>
                                <p class="break-words text-xs text-slate-500">{{ $access->caregiver->email }}</p>
                            </div>

                            <form method="POST" action="{{ route('caregivers.update', $access) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <x-ui.select name="permission" class="!w-40 !py-1.5" aria-label="Permission">
                                    @foreach (\App\Models\CaregiverAccess::PERMISSIONS as $value => $label)
                                        <option value="{{ $value }}" @selected($access->permission === $value)>{{ $label }}</option>
                                    @endforeach
                                </x-ui.select>
                                <x-ui.button type="submit" variant="secondary" size="sm">Save</x-ui.button>
                            </form>

                            <form method="POST" action="{{ route('caregivers.destroy', $access) }}"
                                  onsubmit="return confirm('Remove this person\'s access? It stops working at once.')">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">Remove</x-ui.button>
                            </form>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-slate-500">Nobody else has access to {{ $member->name }}.</p>
                    @endforelse
                </x-ui.card>
            @empty
                <x-ui.card padding="p-0">
                    <x-ui.empty icon="users" title="No family members yet" text="Add a family member, then you can share their records.">
                        <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
                    </x-ui.empty>
                </x-ui.card>
            @endforelse
        </div>
    </div>

    {{-- Shared with me --}}
    <h2 class="mb-3 mt-10 text-lg font-semibold text-slate-900">Shared with me</h2>

    @if ($shared->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="heart" title="Nobody has shared a family member with you" text="When someone gives you access, their family member appears here." />
        </x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($shared as $member)
                @php($access = $member->caregiverAccesses->first())
                <x-ui.card>
                    <div class="flex items-center gap-3">
                        <x-ui.avatar :name="$member->name" />
                        <div class="min-w-0">
                            <p class="break-words font-semibold text-slate-900">{{ $member->name }}</p>
                            <p class="break-words text-xs text-slate-500">Shared by {{ $member->user->name }}</p>
                        </div>
                    </div>

                    <p class="mt-3">
                        <x-ui.badge :color="$access->canEdit() ? 'teal' : 'slate'">{{ $access->permissionLabel() }}</x-ui.badge>
                    </p>

                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <x-ui.button :href="route('family.show', $member)" size="sm"><x-ui.icon name="eye" class="h-4 w-4" /> Open</x-ui.button>
                        <form method="POST" action="{{ route('caregivers.leave', $access) }}" class="ml-auto"
                              onsubmit="return confirm('Stop having access to this family member?')">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="secondary" size="sm">Leave</x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-app-layout>
