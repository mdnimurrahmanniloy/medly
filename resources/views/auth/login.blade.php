<x-guest-layout>
    <h1 class="text-5xl leading-tight text-slate-900">Welcome back</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500">Log in to your Medly account.</p>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <x-ui.field label="Email" name="email">
            <x-ui.input id="email" name="email" type="email" required autofocus autocomplete="username" :value="old('email')" />
        </x-ui.field>

        <x-ui.field label="Password" name="password">
            <x-ui.input id="password" name="password" type="password" required autocomplete="current-password" />
        </x-ui.field>

        <div class="mb-5 flex items-center justify-between">
            <label for="remember_me" class="flex items-center gap-2 text-sm text-slate-600">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                Remember me
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm text-teal-700 hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>

        <x-ui.button type="submit" class="w-full">Log in</x-ui.button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-4 text-center text-sm text-slate-600">
        New here?
        <a href="{{ route('register') }}" class="font-medium text-teal-700 hover:underline">Create an account</a>
        <span class="mx-1 text-slate-300">|</span>
        @if (Route::has('doctor.register'))
            <a href="{{ route('doctor.register') }}" class="font-medium text-teal-700 hover:underline">I am a doctor</a>
        @endif
    </div>
</x-guest-layout>
