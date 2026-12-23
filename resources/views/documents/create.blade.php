<x-app-layout>
    <x-ui.page-header title="Upload document" subtitle="PDF, JPG or PNG, up to 5 MB. Files are private to you." />

    <x-ui.card class="max-w-2xl">
        @if ($members->isEmpty())
            <x-ui.empty icon="users" title="Add a family member first" text="Documents belong to a family member.">
                <x-ui.button :href="route('family.create')">Add family member</x-ui.button>
            </x-ui.empty>
        @else
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="grid gap-x-4 sm:grid-cols-2">
                    <x-ui.field label="Family member" name="family_member_id">
                        <x-ui.select id="family_member_id" name="family_member_id" required>
                            <option value="">Choose...</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id }}" @selected((int) old('family_member_id') === $member->id)>{{ $member->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field label="Document date" name="document_date">
                        <x-ui.input id="document_date" name="document_date" type="date" required :max="now()->toDateString()" :value="old('document_date')" />
                    </x-ui.field>
                </div>

                <x-ui.field label="Title" name="title" hint="For example: Blood test, March.">
                    <x-ui.input id="title" name="title" type="text" required :value="old('title')" />
                </x-ui.field>

                <x-ui.field label="Type" name="type">
                    <x-ui.select id="type" name="type" required>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <x-ui.field label="File" name="file">
                    <input id="file" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-teal-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-teal-700 hover:file:bg-teal-100">
                </x-ui.field>

                <div class="flex items-center gap-3">
                    <x-ui.button type="submit"><x-ui.icon name="upload" class="h-4 w-4" /> Upload</x-ui.button>
                    <x-ui.button :href="route('documents.index')" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-app-layout>
