<x-app-layout>
    <x-ui.page-header title="Shared records" subtitle="Read-only. You can only see what the patient chose to share." />

    {{-- Countdown --}}
    <div x-data="{
            left: {{ $secondsLeft }},
            show() {
                const h = Math.floor(this.left / 3600), m = Math.floor((this.left % 3600) / 60), s = this.left % 60;
                return [h, m, s].map(n => String(n).padStart(2, '0')).join(':');
            },
            init() {
                setInterval(() => {
                    if (this.left > 0) { this.left--; } else { window.location.reload(); }
                }, 1000);
            }
         }"
         class="mb-5 flex items-center gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <x-ui.icon name="clock" class="h-5 w-5 shrink-0" />
        <p>Access ends in <span class="font-semibold tabular-nums" x-text="show()">--:--:--</span>
            (at {{ $session->expires_at->format('d M Y, H:i') }}). It can also be cancelled earlier by the patient.</p>
    </div>

    <x-ui.card class="mb-5">
        <div class="flex items-center gap-4">
            <x-ui.avatar :name="$member->name" size="lg" />
            <div>
                <h2 class="text-lg font-semibold text-slate-900">{{ $member->name }}</h2>
                <p class="text-sm text-slate-500">{{ $member->relationship }}, {{ $member->ageText() }}</p>
            </div>
        </div>
    </x-ui.card>

    @if (! $hasConsent || collect($records)->flatten(1)->isEmpty())
        <x-ui.card padding="p-0">
            <x-ui.empty icon="lock" title="No records have been shared yet" text="The patient has not chosen any records to share in this session." />
        </x-ui.card>
    @else
        <div class="space-y-5">
            @foreach (\App\Services\ShareableRecords::TYPES as $type => [$label, $class])
                @if ($records[$type]->isNotEmpty())
                    <x-ui.card padding="p-0">
                        <div class="border-b border-slate-100 px-5 py-3">
                            <h2 class="font-semibold text-slate-900">{{ $label }}</h2>
                        </div>

                        @foreach ($records[$type] as $item)
                            <div class="border-b border-slate-100 px-5 py-3 text-sm last:border-0">
                                @if ($type === 'document')
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $item->title }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->type }}, {{ $item->document_date->format('d M Y') }}</p>
                                        </div>
                                        <x-ui.button :href="route('share.document', [$token, $item])" target="_blank" variant="secondary" size="sm">
                                            <x-ui.icon name="eye" class="h-4 w-4" /> Open file
                                        </x-ui.button>
                                    </div>
                                @elseif ($type === 'visit')
                                    <p class="font-medium text-slate-900">{{ $item->visit_date->format('d M Y') }}, {{ $item->doctor_name }}</p>
                                    <p class="text-slate-600">{{ $item->diagnosis ?? 'No diagnosis recorded' }}</p>
                                    @if ($item->notes)
                                        <p class="text-xs text-slate-500">{{ $item->notes }}</p>
                                    @endif
                                @elseif ($type === 'medication')
                                    <p class="font-medium text-slate-900">{{ $item->name }}</p>
                                    <p class="text-slate-600">
                                        {{ $item->dose ?? 'No dose recorded' }},
                                        from {{ $item->start_date->format('d M Y') }}{{ $item->stopped_at ? ', stopped ' . $item->stopped_at->format('d M Y') : ($item->end_date ? ', until ' . $item->end_date->format('d M Y') : '') }}
                                    </p>
                                @elseif ($type === 'measurement')
                                    <div class="flex items-center justify-between gap-3">
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $item->referenceRange->type }}: {{ $item->value }} {{ $item->referenceRange->unit }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->measured_at->format('d M Y, H:i') }}. Normal: {{ $item->referenceRange->rangeText() }}</p>
                                        </div>
                                        @if ($item->status === 'high')
                                            <x-ui.badge color="red">High</x-ui.badge>
                                        @elseif ($item->status === 'low')
                                            <x-ui.badge color="blue">Low</x-ui.badge>
                                        @else
                                            <x-ui.badge color="green">Normal</x-ui.badge>
                                        @endif
                                    </div>
                                @else
                                    <p class="font-medium text-slate-900">{{ $item->test_name }}</p>
                                    <p class="text-slate-600">Ordered {{ $item->ordered_date->format('d M Y') }}, {{ ucfirst($item->status) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </x-ui.card>
                @endif
            @endforeach
        </div>
    @endif

    <p class="mt-4 text-xs text-slate-500">Everything on this page was recorded by the patient's family. Your visit is written to their activity log.</p>
</x-app-layout>
