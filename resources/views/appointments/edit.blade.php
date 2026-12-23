<x-app-layout>
    <x-ui.page-header title="Edit appointment" :subtitle="$appointment->title" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('appointments.update', $appointment) }}">
            @method('PUT')
            @include('appointments._form')
        </form>
    </x-ui.card>
</x-app-layout>
