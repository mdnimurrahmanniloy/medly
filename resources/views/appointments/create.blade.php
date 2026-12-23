<x-app-layout>
    <x-ui.page-header title="Add appointment" subtitle="Schedule an appointment so you do not miss it." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="Appointments belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('appointments.store') }}">
                @include('appointments._form')
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
