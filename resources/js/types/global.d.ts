import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            publicSite: {
                supportEmail: string;
                seller: {
                    name: string;
                    inn: string;
                    city: string;
                    phone: string;
                } | null;
            };
            reverb: {
                key: string;
                host: string;
                port: number;
                scheme: string;
            };
            auth: Auth;
            sidebarOpen: boolean;
            horizonUrl: string | null;
            pulseUrl: string | null;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
