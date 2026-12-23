<x-app-layout>
    <x-ui.page-header title="Edit medicine" :subtitle="$medication->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('medications.update', $medication) }}">
            @method('PUT')
            @include('medications._form')
        </form>
    </x-ui.card>
</x-app-layout>
