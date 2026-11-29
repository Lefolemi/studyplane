import { ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const currentTheme = ref(localStorage.getItem('studyplane_theme') || 'light');

export function useTheme() {
    const page = usePage();

    const applyTheme = (theme) => {
        const valid = ['light', 'dark', 'sepia'].includes(theme) ? theme : 'light';
        currentTheme.value = valid;
        document.documentElement.setAttribute('data-theme', valid);
        localStorage.setItem('studyplane_theme', valid);
    };

    const initTheme = () => {
        const userTheme = page.props.auth?.user?.theme_preference;
        applyTheme(userTheme || localStorage.getItem('studyplane_theme') || 'light');
    };

    const setTheme = (theme, persist = true) => {
        applyTheme(theme);
        if (persist && page.props.auth?.user) {
            router.patch('/user/preferences', { theme_preference: theme }, {
                preserveScroll: true,
                preserveState: true,
            });
        }
    };

    const cycleTheme = () => {
        const order = ['light', 'dark', 'sepia'];
        const next = order[(order.indexOf(currentTheme.value) + 1) % order.length];
        setTheme(next, true);
    };

    return { currentTheme, initTheme, setTheme, cycleTheme };
}