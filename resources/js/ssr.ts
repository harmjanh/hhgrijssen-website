import type { PageProps } from '@/types';
import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { renderToString } from '@vue/server-renderer';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, DefineComponent, h } from 'vue';
import { route as ziggyRoute, ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => `${title} - ${appName}`,
        resolve: (name) =>
            resolvePageComponent(
                `./Pages/${name}.vue`,
                import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
            ),
        setup({ App, props, plugin }) {
            const ziggy = (page.props as unknown as PageProps).ziggy;
            const config = { ...ziggy, location: new URL(ziggy.location) };

            // In de browser zet @routes route() op window; hier bestaat dat niet
            globalThis.route = ((
                name?: string,
                params?: any,
                absolute?: boolean,
            ) =>
                ziggyRoute(
                    name as string,
                    params,
                    absolute,
                    config,
                )) as typeof globalThis.route;

            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .use(ZiggyVue, config);
        },
    }),
);
