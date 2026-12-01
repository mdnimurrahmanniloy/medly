@csrf

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700" for="family_member_id">Family member</label>
    <select id="family_member_id" name="family_member_id" required class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
        <option value="">Choose...</option>
        @foreach ($members as $member)
            <option value="{{ $member->id }}" @selected((int) old('family_member_id', $medication->family_member_id ?? 0) === $member->id)>
                {{ $member->name }}
            </option>
        @endforeach
    </select>
    @error('family_member_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700" for="name">Medicine name</label>
    <input id="name" name="name" type="text" required value="{{ old('name', $medication->name ?? '') }}"
           class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
    @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700" for="dose">Dose (for example: 500 mg twice a day)</label>
    <input id="dose" name="dose" type="text" value="{{ old('dose', $medication->dose ?? '') }}"
           class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
    @error('dose')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>

<div class="mb-4 grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700" for="start_date">Start date</label>
        <input id="start_date" name="start_date" type="date" required
               value="{{ old('start_date', isset($medication) ? $medication->start_date->format('Y-m-d') : '') }}"
               class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
        @error('start_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700" for="end_date">End date (optional)</label>
        <input id="end_date" name="end_date" type="date"
               value="{{ old('end_date', isset($medication) && $medication->end_date ? $medication->end_date->format('Y-m-d') : '') }}"
               class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
        @error('end_date')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
</div>

<div class="mb-4">
    <label class="block text-sm font-medium text-gray-700" for="prescriber">Prescribed by</label>
    <input id="prescriber" name="prescriber" type="text" value="{{ old('prescriber', $medication->prescriber ?? '') }}"
           class="mt-1 border-gray-300 rounded-md shadow-sm w-full">
    @error('prescriber')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>

<button type="submit"
        class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
    Save
</button>
<a href="{{ route('medications.index') }}" class="ml-3 text-gray-600">Cancel</a>
