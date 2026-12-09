<x-app-layout>
    <x-ui.page-header title="Doctor verification" subtitle="Approve doctors, or reject them with a reason." />

    <x-ui.card padding="p-0">
        @if ($profiles->isEmpty())
            <x-ui.empty icon="stethoscope" title="No doctors yet" text="Doctors appear here after they register." />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Doctor</th>
                            <th class="px-5 py-3 text-left font-medium">License number</th>
                            <th class="px-5 py-3 text-left font-medium">Status</th>
                            <th class="px-5 py-3 text-left font-medium">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($profiles as $profile)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="px-5 py-4">
                                    <span class="flex items-center gap-3">
                                        <x-ui.avatar :name="$profile->user->name" />
                                        <span>
                                            <span class="block font-medium text-slate-900">{{ $profile->user->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $profile->user->email }}</span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-slate-800">{{ $profile->license_number }}</td>
                                <td class="px-5 py-4">
                                    @if ($profile->status === 'approved')
                                        <x-ui.badge color="green">Approved</x-ui.badge>
                                    @elseif ($profile->status === 'rejected')
                                        <x-ui.badge color="red">Rejected</x-ui.badge>
                                        @if ($profile->rejection_reason)
                                            <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $profile->rejection_reason }}</p>
                                        @endif
                                    @else
                                        <x-ui.badge color="amber">Pending</x-ui.badge>
                                        @if ($profile->resubmit_count > 0)
                                            <p class="mt-1 text-xs text-slate-500">Sent again {{ $profile->resubmit_count }}x</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-start gap-2">
                                        @if ($profile->status !== 'approved')
                                            <form method="POST" action="{{ route('admin.doctors.approve', $profile) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="success" size="sm"><x-ui.icon name="check" class="h-4 w-4" /> Approve</x-ui.button>
                                            </form>
                                        @endif

                                        @if ($profile->status !== 'rejected')
                                            <form method="POST" action="{{ route('admin.doctors.reject', $profile) }}" class="flex gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.input name="rejection_reason" type="text" required placeholder="Reason for rejecting" class="!w-48 !py-1.5" />
                                                <x-ui.button type="submit" variant="danger" size="sm">Reject</x-ui.button>
                                            </form>
                                        @endif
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
