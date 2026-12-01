<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Medicines</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="p-3 bg-yellow-100 text-yellow-900 rounded border border-yellow-300">{{ session('warning') }}</div>
            @endif

            <div class="flex items-center justify-between">
                <a href="{{ route('medications.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                    Add medicine
                </a>

                <form method="GET" action="{{ route('medications.index') }}" class="flex items-center gap-2">
                    <select name="family_member_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All family members</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-2 bg-gray-200 rounded-md text-sm">Filter</button>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                @if ($medications->isEmpty())
                    <p class="text-gray-600">No medicines recorded yet.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2">Medicine</th>
                                <th>Family member</th>
                                <th>Dose</th>
                                <th>Dates</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($medications as $medication)
                                <tr class="border-b align-top">
                                    <td class="py-2">
                                        {{ $medication->name }}
                                        @if ($medication->prescriber)
                                            <div class="text-gray-500">by {{ $medication->prescriber }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $medication->familyMember->name }}</td>
                                    <td>{{ $medication->dose ?? '-' }}</td>
                                    <td>
                                        {{ $medication->start_date->format('d M Y') }}
                                        to
                                        {{ $medication->end_date ? $medication->end_date->format('d M Y') : 'no end date' }}
                                    </td>
                                    <td>
                                        @if ($medication->stopped_at)
                                            <span class="px-2 py-1 bg-gray-200 text-gray-700 rounded">Stopped {{ $medication->stopped_at->format('d M') }}</span>
                                        @elseif ($medication->isActive())
                                            <span class="px-2 py-1 bg-green-100 text-green-800 rounded">Active</span>
                                        @else
                                            <span class="px-2 py-1 bg-gray-200 text-gray-700 rounded">Ended</span>
                                        @endif
                                    </td>
                                    <td class="text-right space-x-2">
                                        <a class="text-blue-600" href="{{ route('medications.edit', $medication) }}">Edit</a>
                                        @if ($medication->isActive())
                                            <form method="POST" action="{{ route('medications.stop', $medication) }}" class="inline"
                                                  onsubmit="return confirm('Stop this medicine today?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-orange-600">Stop</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('medications.destroy', $medication) }}" class="inline"
                                              onsubmit="return confirm('Delete this medicine?')">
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
