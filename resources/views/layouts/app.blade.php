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
<body class="hue-{{ \App\Support\Section::hue() }} antialiased">
    <div x-data="{ sidebar: false }" class="min-h-screen lg:flex">
        @include('layouts.navigation')

        <div class="min-w-0 flex-1">
            {{-- Top bar on small screens --}}
            <div class="m-glass sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 px-4 py-2.5 lg:hidden">
                <button type="button" @click="sidebar = true" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Open menu">
                    <x-ui.icon name="menu" class="h-6 w-6" />
                </button>
                <a href="{{ route('dashboard') }}"><x-ui.logo /></a>
                <x-ui.theme-toggle />
            </div>

            <main class="mx-auto max-w-[110rem] px-4 py-8 sm:px-6 lg:px-10 lg:py-10 2xl:px-14">
                {{-- Messages from the controllers --}}
                @foreach (['status' => ['mint', 'check'], 'warning' => ['lemon', 'warning'], 'error' => ['rose', 'x']] as $key => [$hue, $icon])
                    @if (session($key))
                        <div class="hue-{{ $hue }} m-tint mb-5 flex items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium" role="status">
                            <x-ui.icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
                            <p>{{ session($key) }}</p>
                        </div>
                    @endif
                @endforeach

                @isset($header)
                    <div class="mb-6">{{ $header }}</div>
                @endisset

                {{ $slot }}
            </main>

            <footer class="mx-auto max-w-[110rem] px-4 pb-8 text-xs text-slate-500 sm:px-6 lg:px-10 2xl:px-14">
                Medly keeps health records for awareness and organisation. It does not replace a doctor.
            </footer>
        </div>
    </div>

    {{-- On narrow screens each table row becomes a small card. This copies the column names into it. --}}
    <script>
        document.querySelectorAll('main table').forEach(function (table) {
            var names = [].map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
            table.querySelectorAll('tbody tr').forEach(function (row) {
                [].forEach.call(row.children, function (cell, i) { if (names[i]) cell.dataset.label = names[i]; });
            });
        });
    </script>
</body>
</html>
