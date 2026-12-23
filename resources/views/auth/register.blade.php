<x-guest-layout>
    <h1 class="text-4xl leading-tight text-slate-900">Create your account</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500">Start keeping your family's health records in one place.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <x-ui.field label="Full name" name="name">
            <x-ui.input id="name" name="name" type="text" required autofocus autocomplete="name" :value="old('name')" />
        </x-ui.field>

        <x-ui.field label="Email" name="email">
            <x-ui.input id="email" name="email" type="email" required autocomplete="username" :value="old('email')" />
        </x-ui.field>

        <x-ui.field label="Password" name="password" hint="At least 8 characters.">
            <x-ui.input id="password" name="password" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.field label="Confirm password" name="password_confirmation">
            <x-ui.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.button type="submit" class="mt-1 w-full">Create account</x-ui.button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-4 text-center text-sm text-slate-600">
        Already registered?
        <a href="{{ route('login') }}" class="font-medium text-teal-700 hover:underline">Log in</a>
        <span class="mx-1 text-slate-300">|</span>
        @if (Route::has('doctor.register'))
            <a href="{{ route('doctor.register') }}" class="font-medium text-teal-700 hover:underline">I am a doctor</a>
        @endif
    </div>
</x-guest-layout>
