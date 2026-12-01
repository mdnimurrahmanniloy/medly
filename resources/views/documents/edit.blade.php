<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Document Details</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 mb-4">File: {{ $document->original_name }} (the file itself cannot be replaced here).</p>

                <form method="POST" action="{{ route('documents.update', $document) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700" for="title">Title</label>
                        <input id="title" name="title" type="text" required value="{{ old('title', $document->title) }}"
                               class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                        @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700" for="type">Type</label>
                        <select id="type" name="type" required class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                            @foreach ($types as $type)
                                <option value="{{ $type }}" @selected(old('type', $document->type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700" for="document_date">Document date</label>
                        <input id="document_date" name="document_date" type="date" required
                               value="{{ old('document_date', $document->document_date->format('Y-m-d')) }}"
                               class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                        @error('document_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit"
                            class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Save
                    </button>
                    <a href="{{ route('documents.index') }}" class="ml-3 text-gray-600">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
