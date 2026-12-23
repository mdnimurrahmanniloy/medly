{{-- Loads the colours, and picks light or dark before the page is drawn so it never flashes. --}}
<script>
    try { document.documentElement.dataset.theme = localStorage.getItem('medly-theme') === 'dark' ? 'dark' : 'light'; } catch (e) {}
    function medlyToggleTheme() {
        var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('medly-theme', next); } catch (e) {}
    }
</script>
<link rel="stylesheet" href="{{ asset('css/medly-theme.css') }}?v=5">
