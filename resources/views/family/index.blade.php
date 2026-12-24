<x-app-layout>
    <x-ui.page-header title="Family members" subtitle="The people whose health records you manage.">
        <x-ui.button :href="route('family.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add family member</x-ui.button>
    </x-ui.page-header>

    @if ($members->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="users" title="No family members yet" text="Add yourself or a family member to start keeping health records.">
                <x-ui.button :href="route('family.create')"><x-ui.icon name="plus" class="h-4 w-4" /> Add family member</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($members as $member)
                <x-ui.card class="flex flex-col">
                    <div class="flex items-center gap-4">
                        <x-ui.avatar :name="$member->name" size="lg" />
                        <div class="min-w-0">
                            <a href="{{ route('family.show', $member) }}" class="block break-words text-base font-semibold text-slate-900 hover:text-teal-700">{{ $member->name }}</a>
                            <p class="text-sm text-slate-500">{{ $member->relationship }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <dt class="text-xs text-slate-400">Age</dt>
                            <dd class="font-medium text-slate-800">{{ $member->ageText() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Date of birth</dt>
                            <dd class="font-medium text-slate-800">{{ $member->date_of_birth->format('d M Y') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 flex items-center gap-2 border-t border-slate-100 pt-4">
                        <x-ui.button :href="route('family.show', $member)" size="sm"><x-ui.icon name="eye" class="h-4 w-4" /> Open</x-ui.button>
                        <x-ui.button :href="route('family.edit', $member)" variant="secondary" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /> Edit</x-ui.button>
                        <form method="POST" action="{{ route('family.destroy', $member) }}" class="ml-auto"
                              onsubmit="return confirm('Remove {{ $member->name }} and all of their records and files? This cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" size="sm" :aria-label="'Delete ' . $member->name"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
    @if ($shared->isNotEmpty())
        <h2 class="mb-3 mt-10 text-lg font-semibold text-slate-900">Shared with me</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($shared as $member)
                @php($access = $member->caregiverAccesses->first())
                <x-ui.card class="flex flex-col">
                    <div class="flex items-center gap-4">
                        <x-ui.avatar :name="$member->name" size="lg" />
                        <div class="min-w-0">
                            <a href="{{ route('family.show', $member) }}" class="block break-words text-base font-semibold text-slate-900 hover:text-teal-700">{{ $member->name }}</a>
                            <p class="text-sm text-slate-500">Shared by {{ $member->user->name }}</p>
                        </div>
                    </div>
                    <p class="mt-3">
                        <x-ui.badge :color="$access->canEdit() ? 'teal' : 'slate'">{{ $access->permissionLabel() }}</x-ui.badge>
                    </p>
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <x-ui.button :href="route('family.show', $member)" size="sm"><x-ui.icon name="eye" class="h-4 w-4" /> Open</x-ui.button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</x-app-layout>
