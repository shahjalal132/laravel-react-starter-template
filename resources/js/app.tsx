import '../css/app.css';
import './bootstrap';
import './i18n'; // Initialize i18n

import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { ThemeProvider } from './Contexts/ThemeContext';
import type { ComponentType } from 'react';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const pages = import.meta.glob<{ default: ComponentType<any> }>('./Pages/**/*.tsx');

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: async (name) => {
        const load = pages[`./Pages/${name}.tsx`];
        if (!load) throw new Error(`Page not found: ${name}`);
        return (await load()).default;
    },
    setup({ el, App, props }) {
        if (!el) throw new Error('Inertia root element is missing');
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
