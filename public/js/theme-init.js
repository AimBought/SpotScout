/*
 * Ustawia motyw (jasny lub ciemny) przed pierwszym wyświetleniem strony, żeby nie mignęło jasne tło.
 *
 * To jedyny zwykły skrypt synchroniczny w <head>. Moduły ES zawsze uruchamiają się dopiero po wczytaniu
 * całego dokumentu, więc nie zdążyłyby przed pierwszym renderem. Przełącznik motywu obsługuje theme.js.
 */
(() => {
    let storedTheme = null;
    try {
        storedTheme = localStorage.getItem('theme');
    } catch {
        // localStorage bywa niedostępny (np. tryb prywatny z blokadą danych witryn).
    }

    const isStoredThemeValid = storedTheme === 'dark' || storedTheme === 'light';
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.setAttribute('data-theme', isStoredThemeValid ? storedTheme : (prefersDark ? 'dark' : 'light'));
})();
