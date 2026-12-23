import { router } from '@inertiajs/react';

/** Keeps the document language, and pages restored by the back button, in the chosen language. */
export function syncLanguage(): void {
    if (typeof window === 'undefined') {
        return;
    }

    let isRestoredFromHistory = false;

    window.addEventListener('popstate', () => {
        isRestoredFromHistory = true;
    });

    router.on('success', (event) => {
        document.documentElement.lang = event.detail.page.props.locale;
    });

    router.on('navigate', (event) => {
        const isOutdated =
            isRestoredFromHistory &&
            event.detail.page.props.locale !== document.documentElement.lang;

        isRestoredFromHistory = false;

        if (isOutdated) {
            router.reload();
        }
    });
}
