/**
 * Przełącznik jasnego i ciemnego motywu.
 *
 * Wybór użytkownika jest zapamiętany w localStorage. Bez zapisanego wyboru obowiązuje motyw
 * systemowy, także gdy zmieni się on przy otwartej stronie. Pierwsze ustawienie motywu, jeszcze
 * przed wyświetleniem strony, wykonuje theme-init.js.
 */
const STORAGE_KEY = 'theme';
const DARK = 'dark';
const LIGHT = 'light';
const systemDarkMode = window.matchMedia('(prefers-color-scheme: dark)');

function readStoredTheme() {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);

        return stored === DARK || stored === LIGHT ? stored : null;
    } catch {
        // localStorage bywa niedostępny (np. tryb prywatny z blokadą danych witryn).
        return null;
    }
}

function preferredTheme() {
    return readStoredTheme() ?? (systemDarkMode.matches ? DARK : LIGHT);
}

/** Ustawia motyw na <html> i opis przycisku; save: czy zapamiętać wybór. */
function applyTheme(theme, {save}) {
    document.documentElement.setAttribute('data-theme', theme);
    if (save) {
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            // Motyw działa na bieżącej stronie, nawet jeśli nie da się go zapamiętać.
        }
    }

    const toggle = document.querySelector('.theme-toggle');
    const isDark = theme === DARK;
    toggle?.setAttribute('aria-pressed', String(isDark));
    toggle?.setAttribute('aria-label', isDark ? 'Włącz jasny motyw' : 'Włącz ciemny motyw');
}

function initThemeToggle() {
    applyTheme(preferredTheme(), {save: false});

    document.querySelector('.theme-toggle')?.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme');
        applyTheme(current === DARK ? LIGHT : DARK, {save: true});
    });

    systemDarkMode.addEventListener('change', event => {
        if (readStoredTheme() === null) applyTheme(event.matches ? DARK : LIGHT, {save: false});
    });
}

initThemeToggle();
