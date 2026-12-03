import { createApp, h, type DefineComponent } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";

const pages = import.meta.glob<{ default: DefineComponent }>(
    "./Pages/**/*.vue",
);

createInertiaApp({
    title: (title) => (title ? `${title} · GONIP` : "GONIP — Tryout CPNS"),
    resolve: async (name) => {
        const page = await pages[`./Pages/${name}.vue`]?.();
        if (!page) {
            throw new Error(`Inertia page "${name}" tidak ditemukan.`);
        }
        return page.default;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: "#0d9488",
        showSpinner: true,
    },
});
