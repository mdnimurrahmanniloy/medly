<x-app-layout>
    <x-ui.page-header title="Edit family member" :subtitle="$member->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('family.update', $member) }}">
            @method('PUT')
            @include('family._form')
        </form>
    </x-ui.card>
</x-app-layout>
