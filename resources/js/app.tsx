import '../css/app.css';
import './bootstrap';
import './i18n'; // Initialize i18n

import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { ThemeProvider } from './Contexts/ThemeContext';
import type { ComponentType } from 'react';
import starterContent from './starterContent';

// The saved "App name" setting wins; starter-content.json is the default.
let appName = starterContent.app.name;
const appNameFrom = (props: any): string => props?.settings?.general?.app_name || starterContent.app.name;
const pages = import.meta.glob<{ default: ComponentType<any> }>('./Pages/**/*.tsx');

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const load = pages[`./Pages/${name}.tsx`];
        if (!load) throw new Error(`Page not found: ${name}`);
        return (await load()).default;
    },
    setup({ el, App, props }) {
        if (!el) throw new Error('Inertia root element is missing');
        appName = appNameFrom(props.initialPage.props);
        router.on('navigate', (event) => {
            appName = appNameFrom(event.detail.page.props);
        });
        const root = createRoot(el);

        root.render(
            <ThemeProvider>
                <App {...props} />
            </ThemeProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});
