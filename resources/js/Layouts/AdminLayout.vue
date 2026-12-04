<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

/**
 * Header admin. Halaman admin sebelumnya tidak saling terhubung: satu-satunya
 * tautan kembali ada di halaman import dan edit soal, jadi setelah membuka
 * "Kelola" pengunjung tidak bisa berpindah bagian.
 *
 * Layout ini juga yang memegang kolom konten (prop `max`), supaya halaman
 * tinggal mengganti div akarnya tanpa menulis ulang indentasi isinya.
 */

const props = withDefaults(defineProps<{ max?: string }>(), {
    max: "max-w-5xl",
});

const tabs = [
    { href: "/admin/questions", label: "Bank soal" },
    { href: "/admin/import", label: "Import soal" },
    { href: "/admin/exam-groups", label: "Paket ujian" },
    { href: "/admin/passing-grades", label: "Passing grade" },
];

const page = usePage();
const currentPath = computed(() => page.url.split("?")[0]);
</script>

<template>
    <AppLayout>
        <div class="border-b bg-white">
            <nav
                aria-label="Bagian admin"
                class="mx-auto flex max-w-5xl flex-wrap gap-1 px-4"
            >
                <Link
                    v-for="tab in tabs"
                    :key="tab.href"
                    :href="tab.href"
                    class="border-b-2 px-3 py-2.5 text-sm transition-colors"
                    :class="
                        currentPath.startsWith(tab.href)
                            ? 'border-teal-600 font-semibold text-teal-700'
                            : 'border-transparent text-slate-500 hover:text-slate-800'
                    "
                >
                    {{ tab.label }}
                </Link>
            </nav>
        </div>

        <div class="mx-auto px-4 py-10" :class="props.max">
            <slot />
        </div>
    </AppLayout>
</template>
