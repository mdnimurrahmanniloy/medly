<x-app-layout>
    <x-ui.page-header title="Add family member" subtitle="Create a profile so you can keep their records." />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('family.store') }}">
            @include('family._form')
        </form>
    </x-ui.card>
</x-app-layout>
