<x-app-layout>
    <x-ui.page-header title="Edit document details" :subtitle="$document->original_name" />

    <x-ui.card class="max-w-2xl">
        <p class="mb-4 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-600">
            You can change the title, type and date. The file itself cannot be replaced here. To use a different file, upload it again and delete this one.
        </p>

        <form method="POST" action="{{ route('documents.update', $document) }}">
            @csrf
            @method('PUT')

            <x-ui.field label="Title" name="title">
                <x-ui.input id="title" name="title" type="text" required :value="old('title', $document->title)" />
            </x-ui.field>

            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-ui.field label="Type" name="type">
                    <x-ui.select id="type" name="type" required>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $document->type) === $type)>{{ $type }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field label="Document date" name="document_date">
                    <x-ui.input id="document_date" name="document_date" type="date" required :max="now()->toDateString()"
                                :value="old('document_date', $document->document_date->format('Y-m-d'))" />
                </x-ui.field>
            </div>

            <div class="flex items-center gap-3">
                <x-ui.button type="submit">Save</x-ui.button>
                <x-ui.button :href="route('documents.index')" variant="ghost">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-app-layout>
