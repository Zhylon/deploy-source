/**
 * Color mode "light", "dark" or "auto" (follows the operating system). The initial value is set by
 * an inline script in the layout to prevent flickering.
 */
const dark = window.matchMedia('(prefers-color-scheme: dark)');
const stored = () => localStorage.getItem('theme') ?? 'auto';

function apply() {
    const theme = stored();
    document.documentElement.dataset.bsTheme = theme === 'auto' ? (dark.matches ? 'dark' : 'light') : theme;

    document.querySelectorAll('[data-theme]').forEach((button) => {
        const active = button.dataset.theme === theme;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', String(active));
    });
}

document.querySelectorAll('[data-theme]').forEach((button) => {
    button.addEventListener('click', () => {
        localStorage.setItem('theme', button.dataset.theme);
        apply();
    });
});

dark.addEventListener('change', apply);
apply();
