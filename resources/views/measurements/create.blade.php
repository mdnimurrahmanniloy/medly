<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Add Reading</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($members->isEmpty())
                    <p class="text-gray-600">Add a family member first, then you can record a reading.</p>
                @elseif ($ranges->isEmpty())
                    <p class="text-gray-600">No reading types found. Run: php artisan db:seed --class=ReferenceRangeSeeder</p>
                @else
                    <form method="POST" action="{{ route('measurements.store') }}">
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
                            <label class="block text-sm font-medium text-gray-700" for="reference_range_id">Type of reading</label>
                            <select id="reference_range_id" name="reference_range_id" required class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                                <option value="">Choose...</option>
                                @foreach ($ranges as $range)
                                    <option value="{{ $range->id }}" @selected((int) old('reference_range_id') === $range->id)>
                                        {{ $range->type }} ({{ $range->unit }})
                                    </option>
                                @endforeach
                            </select>
                            @error('reference_range_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="value">Value</label>
                            <input id="value" name="value" type="number" step="0.01" min="0" required value="{{ old('value') }}"
                                   class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                            @error('value')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700" for="measured_at">Date and time of the reading</label>
                            <input id="measured_at" name="measured_at" type="datetime-local" required value="{{ old('measured_at') }}"
                                   class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
                            @error('measured_at')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>

                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                            Save reading
                        </button>
                        <a href="{{ route('measurements.index') }}" class="ml-3 text-gray-600">Cancel</a>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
