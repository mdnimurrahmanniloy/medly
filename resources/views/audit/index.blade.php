<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Activity Log</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <p class="text-sm text-gray-600">
                A permanent record of who did what and when. Entries cannot be edited or deleted.
            </p>

            <form method="GET" action="{{ route('audit.index') }}" class="flex items-center gap-2">
                <select name="family_member_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="">All family members</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((int) request('family_member_id') === $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3 py-2 bg-gray-200 rounded-md text-sm">Filter</button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                @if ($logs->isEmpty())
                    <p class="text-gray-600">No activity recorded yet.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2">When</th>
                                <th>Who</th>
                                <th>Family member</th>
                                <th>Action</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr class="border-b align-top">
                                    <td class="py-2 whitespace-nowrap">{{ $log->created_at->format('d M Y, H:i') }}</td>
                                    <td>{{ $log->user->name ?? 'Deleted user' }}</td>
                                    <td>{{ $log->familyMember->name ?? '-' }}</td>
                                    <td>{{ $log->actionLabel() }}</td>
                                    <td class="text-gray-600">{{ $log->description ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="mt-4">{{ $logs->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
