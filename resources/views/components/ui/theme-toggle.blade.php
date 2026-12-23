<button type="button" onclick="medlyToggleTheme()" aria-label="Switch between light and dark" title="Light or dark"
        {{ $attributes->merge(['class' => 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-slate-900']) }}>
    <x-ui.icon name="moon" class="show-light h-5 w-5" />
    <x-ui.icon name="sun" class="show-dark h-5 w-5" />
</button>
