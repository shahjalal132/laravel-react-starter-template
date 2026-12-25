import type axios from 'axios';

declare global {
    interface AppPageProps extends Record<string, any> {
        auth: {
            user: {
                id: number;
                name: string;
                email: string;
                roles: string[];
                permissions: string[];
                can_access_admin: boolean;
                [key: string]: any;
            };
        };
        flash?: { success?: string; error?: string; [key: string]: any };
        settings?: Record<string, Record<string, any>>;
    }

    const route: {
        (): { current: (name: string, params?: any) => boolean };
        (name: string, params?: any): string;
    };

    interface Window {
        axios: typeof axios;
    }
}

export {};
