<x-app-layout>
    <x-ui.page-header title="Add visit" subtitle="Record what happened at the doctor." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="Visits belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('visits.store') }}">
                @include('visits._form')
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
