(() => {
    let storedTheme = null;

    try {
        storedTheme = localStorage.getItem('theme');
    } catch {
        // Storage can be unavailable in private or restricted browsing contexts.
    }

    const validStoredTheme = storedTheme === 'dark' || storedTheme === 'light'
        ? storedTheme
        : null;
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.setAttribute(
        'data-theme',
        validStoredTheme || (prefersDark ? 'dark' : 'light')
    );
})();
