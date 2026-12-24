<x-app-layout>
    <x-ui.page-header title="Choose what to share" :subtitle="'For ' . $member->name . '. Only ticked records are visible to the doctor.'">
        <x-ui.button :href="route('sharing.show', $session)" variant="secondary">Back to link</x-ui.button>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('sharing.saveRecords', $session) }}">
        @csrf
        @method('PUT')

        <div class="space-y-5">
            @foreach (\App\Services\ShareableRecords::TYPES as $type => [$label, $class])
                @php($items = $available[$type])
                @php($chosen = collect($selected->get($type, [])))

                <x-ui.card padding="p-0">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                        <h2 class="font-semibold text-slate-900">{{ $label }}</h2>
                        <x-ui.badge>{{ $items->count() }}</x-ui.badge>
                    </div>

                    @forelse ($items as $item)
                        <label class="flex cursor-pointer items-start gap-3 border-b border-slate-100 px-5 py-3 last:border-0 hover:bg-slate-50">
                            <input type="checkbox" name="records[{{ $type }}][]" value="{{ $item->id }}"
                                   class="mt-1 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                   @checked($chosen->contains($item->id))>
                            <span class="text-sm">
                                @if ($type === 'document')
                                    <span class="font-medium text-slate-900">{{ $item->title }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item->type }}, {{ $item->document_date->format('d M Y') }}</span>
                                @elseif ($type === 'visit')
                                    <span class="font-medium text-slate-900">{{ $item->visit_date->format('d M Y') }}, {{ $item->doctor_name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item->diagnosis ?? 'No diagnosis recorded' }}</span>
                                @elseif ($type === 'medication')
                                    <span class="font-medium text-slate-900">{{ $item->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item->dose ?? 'No dose recorded' }}, from {{ $item->start_date->format('d M Y') }}</span>
                                @elseif ($type === 'measurement')
                                    <span class="font-medium text-slate-900">{{ $item->referenceRange->type }}: {{ $item->value }} {{ $item->referenceRange->unit }}</span>
                                    <span class="block text-xs text-slate-500">{{ $item->measured_at->format('d M Y, H:i') }}</span>
                                @else
                                    <span class="font-medium text-slate-900">{{ $item->test_name }}</span>
                                    <span class="block text-xs text-slate-500">Ordered {{ $item->ordered_date->format('d M Y') }}, {{ ucfirst($item->status) }}</span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="px-5 py-4 text-sm text-slate-500">Nothing recorded yet.</p>
                    @endforelse
                </x-ui.card>
            @endforeach
        </div>

        <x-ui.card class="mt-5">
            <label class="flex items-start gap-3 text-sm text-slate-700">
                <input type="checkbox" name="consent" value="1" class="mt-1 rounded border-slate-300 text-teal-600 focus:ring-teal-500" @checked($hasConsent || old('consent'))>
                <span>
                    <span class="font-medium text-slate-900">I agree to share the selected records.</span>
                    A verified doctor who opens the link, until it expires or I revoke it, will be able to read them.
                    Every time they look, it is written to my activity log.
                </span>
            </label>
            @error('consent')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

            <div class="mt-5 flex items-center gap-3">
                <x-ui.button type="submit"><x-ui.icon name="check" class="h-4 w-4" /> Save</x-ui.button>
                <x-ui.button :href="route('sharing.show', $session)" variant="ghost">Cancel</x-ui.button>
            </div>
        </x-ui.card>
    </form>
</x-app-layout>
