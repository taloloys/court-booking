{{-- Zero-FOUC early theme hydration before first paint --}}
<script>
    (() => {
        try {
            const saved = localStorage.getItem('rally-theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        } catch (_) {}
    })();
</script>
