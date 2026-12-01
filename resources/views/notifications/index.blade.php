<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Alerts</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-3 py-2 bg-gray-200 rounded-md text-sm">Mark all as read</button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y">
                @forelse ($notifications as $notification)
                    <div class="p-4 flex items-start justify-between gap-4 {{ $notification->isUnread() ? 'bg-yellow-50' : '' }}">
                        <div>
                            <p class="{{ $notification->isUnread() ? 'font-semibold' : 'text-gray-700' }}">{{ $notification->message }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ $notification->created_at->format('d M Y, H:i') }}</p>
                        </div>

                        @if ($notification->isUnread())
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-blue-600 text-sm whitespace-nowrap">Mark read</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="p-4 text-gray-600">No alerts yet.</p>
                @endforelse
            </div>

            <div>{{ $notifications->links() }}</div>

            <p class="text-xs text-gray-500">Alerts are for awareness only. They do not replace a doctor.</p>
        </div>
    </div>
</x-app-layout>
