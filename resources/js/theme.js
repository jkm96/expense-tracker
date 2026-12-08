// Light/dark theme. The initial class is set by an inline script in the
// layout <head> (before paint); this module only handles changes.
const STORAGE_KEY = 'theme';

const theme = {
    get current() {
        return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    },

    set(value) {
        document.documentElement.classList.toggle('dark', value === 'dark');
        localStorage.setItem(STORAGE_KEY, value);
        window.dispatchEvent(new CustomEvent('theme-changed', {detail: {theme: value}}));
    },

    toggle() {
        this.set(this.current === 'dark' ? 'light' : 'dark');
    },
};

export default theme;
