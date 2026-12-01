<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Health Readings</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="p-3 bg-red-100 text-red-800 rounded border border-red-300">{{ session('warning') }}</div>
            @endif

            <div class="flex items-center justify-between">
                <a href="{{ route('measurements.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    Add reading
                </a>

                <form method="GET" action="{{ route('measurements.index') }}" class="flex items-center gap-2">
                    <select name="family_member_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All family members</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                    <select name="reference_range_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All types</option>
                        @foreach ($ranges as $range)
                            <option value="{{ $range->id }}" @selected((int) request('reference_range_id') === $range->id)>{{ $range->type }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-2 bg-gray-200 rounded-md text-sm">Filter</button>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                @if ($measurements->isEmpty())
                    <p class="text-gray-600">No readings yet.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2">When</th>
                                <th>Family member</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($measurements as $measurement)
                                <tr class="border-b align-top">
                                    <td class="py-2 whitespace-nowrap">{{ $measurement->measured_at->format('d M Y, H:i') }}</td>
                                    <td>{{ $measurement->familyMember->name }}</td>
                                    <td>
                                        {{ $measurement->referenceRange->type }}
                                        <div class="text-gray-500">normal: {{ $measurement->referenceRange->rangeText() }}</div>
                                    </td>
                                    <td>{{ $measurement->value }} {{ $measurement->referenceRange->unit }}</td>
                                    <td>
                                        {{-- Words as well as colour, so the status is clear without colour. --}}
                                        @if ($measurement->status === 'high')
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded">High</span>
                                        @elseif ($measurement->status === 'low')
                                            <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded">Low</span>
                                        @else
                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded">Normal</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <form method="POST" action="{{ route('measurements.destroy', $measurement) }}" class="inline"
                                              onsubmit="return confirm('Delete this reading?')">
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

            <p class="text-xs text-gray-500">Alerts are for awareness only. They do not replace a doctor.</p>
        </div>
    </div>
</x-app-layout>
