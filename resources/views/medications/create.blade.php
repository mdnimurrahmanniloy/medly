<x-app-layout>
    <x-ui.page-header title="Add medicine" subtitle="The name is checked against the member's recorded allergies." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="Medicines belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('medications.store') }}">
                @include('medications._form')
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
