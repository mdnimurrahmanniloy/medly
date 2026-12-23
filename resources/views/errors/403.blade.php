<x-guest-layout>
    <div class="text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
            <x-ui.icon name="lock" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-4xl leading-tight text-slate-900">You are not allowed to do that</h1>
        <p class="mt-2 text-sm text-slate-600">
            This page or action is not available to your account.
            If you are a caregiver with view-only access, ask the owner to give you edit access.
        </p>
        <div class="mt-6 flex justify-center gap-2">
            <x-ui.button :href="route('dashboard')">Go to dashboard</x-ui.button>
            <x-ui.button :href="url()->previous()" variant="secondary">Go back</x-ui.button>
        </div>
    </div>
</x-guest-layout>
