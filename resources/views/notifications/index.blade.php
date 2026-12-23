<x-app-layout>
    <x-ui.page-header title="Alerts" subtitle="Messages about readings outside the normal range.">
        @if ($notifications->count() > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="secondary"><x-ui.icon name="check" class="h-4 w-4" /> Mark all as read</x-ui.button>
            </form>
        @endif
    </x-ui.page-header>

    <x-ui.card padding="p-0">
        @forelse ($notifications as $notification)
            <div class="flex items-start gap-4 border-b border-slate-100 px-5 py-4 last:border-0 {{ $notification->isUnread() ? 'bg-amber-50/60' : '' }}">
                <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $notification->isUnread() ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-400' }}">
                    <x-ui.icon name="bell" class="h-5 w-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $notification->isUnread() ? 'font-semibold text-slate-900' : 'text-slate-600' }}">{{ $notification->message }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $notification->created_at->format('d M Y, H:i') }}{{ $notification->familyMember ? ', ' . $notification->familyMember->name : '' }}
                    </p>
                </div>

                @if ($notification->isUnread())
                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button type="submit" variant="ghost" size="sm">Mark read</x-ui.button>
                    </form>
                @endif
            </div>
        @empty
            <x-ui.empty icon="bell" title="No alerts" text="You will see a message here when a reading is outside the normal range." />
        @endforelse
    </x-ui.card>

    @if ($notifications->hasPages())
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif

    <p class="mt-3 text-xs text-slate-500">Alerts are for awareness only. They do not replace a doctor.</p>
</x-app-layout>
