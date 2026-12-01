<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Medical Documents</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            <a href="{{ route('documents.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Upload document
            </a>

            {{-- Filters --}}
            <form method="GET" action="{{ route('documents.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs text-gray-600" for="family_member_id">Family member</label>
                    <select id="family_member_id" name="family_member_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600" for="type">Type</label>
                    <select id="type" name="type" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-600" for="from">From</label>
                    <input id="from" name="from" type="date" value="{{ request('from') }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-600" for="to">To</label>
                    <input id="to" name="to" type="date" value="{{ request('to') }}" class="border-gray-300 rounded-md shadow-sm text-sm">
                </div>
                <button type="submit" class="px-3 py-2 bg-gray-200 rounded-md text-sm">Filter</button>
                <a href="{{ route('documents.index') }}" class="px-3 py-2 text-sm text-gray-600">Clear</a>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                @if ($documents->isEmpty())
                    <p class="text-gray-600">No documents found.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2">Date</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Family member</th>
                                <th>File</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($documents as $document)
                                <tr class="border-b align-top">
                                    <td class="py-2">{{ $document->document_date->format('d M Y') }}</td>
                                    <td>{{ $document->title }}</td>
                                    <td>{{ $document->type }}</td>
                                    <td>{{ $document->familyMember->name }}</td>
                                    <td class="text-gray-500">{{ $document->original_name }} ({{ $document->readableSize() }})</td>
                                    <td class="text-right space-x-2">
                                        <a class="text-blue-600" target="_blank" href="{{ route('documents.view', $document) }}">View</a>
                                        <a class="text-blue-600" href="{{ route('documents.download', $document) }}">Download</a>
                                        <a class="text-blue-600" href="{{ route('documents.edit', $document) }}">Edit</a>
                                        <form method="POST" action="{{ route('documents.destroy', $document) }}" class="inline"
                                              onsubmit="return confirm('Delete this document and its file?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
