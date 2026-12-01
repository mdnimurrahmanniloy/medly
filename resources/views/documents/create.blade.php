<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Upload Document</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($members->isEmpty())
                    <p class="text-gray-600">Add a family member first, then you can upload a document.</p>
                @else
                    <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="family_member_id">Family member</label>
                            <select id="family_member_id" name="family_member_id" required class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                                <option value="">Choose...</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id }}" @selected((int) old('family_member_id') === $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                            @error('family_member_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="title">Title</label>
                            <input id="title" name="title" type="text" required value="{{ old('title') }}"
                                   class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                            @error('title')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="type">Type</label>
                            <select id="type" name="type" required class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            @error('type')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="document_date">Document date</label>
                            <input id="document_date" name="document_date" type="date" required value="{{ old('document_date') }}"
                                   class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                            @error('document_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="file">File (PDF, JPG or PNG, up to 5 MB)</label>
                            <input id="file" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png" class="mt-1 w-full">
                            @error('file')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            Upload
                        </button>
                        <a href="{{ route('documents.index') }}" class="ml-3 text-gray-600">Cancel</a>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
