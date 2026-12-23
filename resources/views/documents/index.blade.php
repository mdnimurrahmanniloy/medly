<x-app-layout>
    @php
        $typeColors = ['Prescription' => 'teal', 'Test report' => 'blue', 'Discharge summary' => 'amber', 'Other' => 'slate'];
    @endphp

    <x-ui.page-header title="Medical documents" subtitle="Prescriptions, test reports and other files, stored privately.">
        <x-ui.button :href="route('documents.create')"><x-ui.icon name="upload" class="h-4 w-4" /> Upload document</x-ui.button>
    </x-ui.page-header>

    {{-- Filters --}}
    <x-ui.card class="mb-4">
        <form method="GET" action="{{ route('documents.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <div>
                <label for="family_member_id" class="mb-1 block text-xs font-medium text-slate-500">Family member</label>
                <x-ui.select id="family_member_id" name="family_member_id">
                    <option value="">All</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <label for="type" class="mb-1 block text-xs font-medium text-slate-500">Type</label>
                <x-ui.select id="type" name="type">
                    <option value="">All</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <label for="from" class="mb-1 block text-xs font-medium text-slate-500">From</label>
                <x-ui.input id="from" name="from" type="date" :value="request('from')" />
            </div>
            <div>
                <label for="to" class="mb-1 block text-xs font-medium text-slate-500">To</label>
                <x-ui.input id="to" name="to" type="date" :value="request('to')" />
            </div>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary"><x-ui.icon name="search" class="h-4 w-4" /> Filter</x-ui.button>
                <x-ui.button :href="route('documents.index')" variant="ghost">Clear</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card padding="p-0">
        @if ($documents->isEmpty())
            <x-ui.empty icon="file" title="No documents found" text="Upload a PDF or a photo of a prescription or report. Only you can open it.">
                <x-ui.button :href="route('documents.create')"><x-ui.icon name="upload" class="h-4 w-4" /> Upload document</x-ui.button>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Document</th>
                            <th class="px-5 py-3 text-left font-medium">Type</th>
                            <th class="px-5 py-3 text-left font-medium">Family member</th>
                            <th class="px-5 py-3 text-left font-medium">Date</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($documents as $document)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <span class="flex items-start gap-3">
                                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                            <x-ui.icon name="file" class="h-5 w-5" />
                                        </span>
                                        <span>
                                            <span class="block font-medium text-slate-900">{{ $document->title }}</span>
                                            <span class="block text-xs text-slate-500">{{ $document->original_name }} ({{ $document->readableSize() }})</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-5 py-3"><x-ui.badge :color="$typeColors[$document->type] ?? 'slate'">{{ $document->type }}</x-ui.badge></td>
                                <td class="px-5 py-3">{{ $document->familyMember->name }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $document->document_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <x-ui.button :href="route('documents.view', $document)" target="_blank" variant="secondary" size="sm"><x-ui.icon name="eye" class="h-4 w-4" /> View</x-ui.button>
                                        <x-ui.button :href="route('documents.download', $document)" variant="secondary" size="sm"><x-ui.icon name="download" class="h-4 w-4" /> Download</x-ui.button>
                                        <x-ui.button :href="route('documents.edit', $document)" variant="ghost" size="sm"><x-ui.icon name="pencil" class="h-4 w-4" /></x-ui.button>
                                        <form method="POST" action="{{ route('documents.destroy', $document) }}" onsubmit="return confirm('Delete this document and its file?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm" aria-label="Delete document"><x-ui.icon name="trash" class="h-4 w-4" /></x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</x-app-layout>
