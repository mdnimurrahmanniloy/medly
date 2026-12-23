<x-app-layout>
    <x-ui.page-header title="Edit visit" :subtitle="$visit->familyMember->name . ', ' . $visit->visit_date->format('d M Y')" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('visits.update', $visit) }}">
            @method('PUT')
            @include('visits._form')
        </form>
    </x-ui.card>
</x-app-layout>
