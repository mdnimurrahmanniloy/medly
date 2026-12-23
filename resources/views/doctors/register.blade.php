<x-guest-layout>
    <h1 class="text-4xl leading-tight text-slate-900">Doctor registration</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500">
        An admin will check your license number. You can use doctor features once you are approved.
    </p>

    <form method="POST" action="{{ route('doctor.register') }}">
        @csrf

        <x-ui.field label="Full name" name="name">
            <x-ui.input id="name" name="name" type="text" required autofocus :value="old('name')" />
        </x-ui.field>

        <x-ui.field label="Email" name="email">
            <x-ui.input id="email" name="email" type="email" required :value="old('email')" />
        </x-ui.field>

        <x-ui.field label="Medical license number" name="license_number">
            <x-ui.input id="license_number" name="license_number" type="text" required :value="old('license_number')" />
        </x-ui.field>

        <x-ui.field label="Password" name="password" hint="At least 8 characters.">
            <x-ui.input id="password" name="password" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.field label="Confirm password" name="password_confirmation">
            <x-ui.input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.field>

        <x-ui.button type="submit" class="mt-1 w-full">Register as doctor</x-ui.button>
    </form>

    <p class="mt-6 border-t border-slate-100 pt-4 text-center text-sm text-slate-600">
        Already registered? <a href="{{ route('login') }}" class="font-medium text-teal-700 hover:underline">Log in</a>
    </p>
</x-guest-layout>
