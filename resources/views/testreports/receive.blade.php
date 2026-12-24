<x-app-layout>
    <x-ui.page-header title="Report received" :subtitle="$test->test_name . ' for ' . $test->familyMember->name" />

    <x-ui.card class="max-w-2xl">
        <form method="POST" action="{{ route('tests.markReceived', $test) }}">
            @csrf
            @method('PATCH')

            <x-ui.field label="Link the report (optional)" name="medical_document_id"
                        hint="Upload the report under Documents first, then pick it here. You can also leave it empty.">
                <x-ui.select id="medical_document_id" name="medical_document_id">
                    <option value="">No document yet</option>
                    @foreach ($documents as $document)
                        <option value="{{ $document->id }}" @selected((int) old('medical_document_id') === $document->id)>
                            {{ $document->title }} ({{ $document->type }}, {{ $document->document_date->format('d M Y') }})
                        </option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>

            @if ($documents->isEmpty())
                <p class="mb-4 text-sm text-slate-500">
                    There are no documents for {{ $test->familyMember->name }} yet.
                    <a class="text-teal-700 hover:underline" href="{{ route('documents.create') }}">Upload the report</a> first if you want to link it.
                </p>
            @endif

            <div class="flex items-center gap-3">
                <x-ui.button type="submit"><x-ui.icon name="check" class="h-4 w-4" /> Mark as received</x-ui.button>
                <x-ui.button :href="route('tests.index')" variant="ghost">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-app-layout>
