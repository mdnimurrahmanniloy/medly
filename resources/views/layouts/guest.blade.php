<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Medly') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('layouts._theme')
</head>
<body class="antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        {{-- Left: artwork and one sentence (large screens only) --}}
        <div class="m-art-deep relative hidden flex-col justify-between p-12 text-white lg:flex xl:p-16">
            <a href="/" class="m-serif text-4xl leading-none">Medly</a>
            <p class="m-serif max-w-md text-5xl leading-[1.08]">Everyone at home, <em>looked after.</em></p>
        </div>

        {{-- Right: the form --}}
        <div class="relative flex min-h-screen flex-col items-center justify-center px-6 py-16">
            <x-ui.theme-toggle class="absolute right-4 top-4" />
            <div class="w-full max-w-sm">
                <a href="/" class="mb-12 block lg:hidden"><x-ui.logo size="lg" /></a>
                {{ $slot }}
                <p class="mt-10 text-xs text-slate-500">Medly keeps records. It does not replace a doctor.</p>
            </div>
        </div>
    </div>
</body>
</html>
