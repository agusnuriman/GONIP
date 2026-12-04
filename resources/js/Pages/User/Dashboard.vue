<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

type Package = {
    id: number;
    name: string;
    duration_minutes: number;
    sections_count: number;
    url: string;
};

type GradeRow = {
    id: number;
    package: string | null;
    status: string;
    total_raw: number | null;
    verdict: string | null;
    url: string | null;
};

defineProps<{ packages: Package[]; grades: GradeRow[] }>();

const verdictLabel: Record<string, string> = {
    pass: "Lolos",
    fail: "Belum lolos",
};
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-3xl px-4 py-12">
            <h1 class="text-2xl font-bold">Dashboard</h1>

            <section class="mt-8">
                <h2 class="text-lg font-semibold">Paket tryout kamu</h2>
                <p
                    v-if="packages.length === 0"
                    class="mt-2 text-sm text-slate-600"
                >
                    Belum ada paket yang bisa kamu ikuti. Minta admin memberi
                    akses.
                </p>
                <ul v-else class="mt-3 space-y-3">
                    <li
                        v-for="p in packages"
                        :key="p.id"
                        class="rounded border bg-white p-4"
                    >
                        <Link
                            :href="p.url"
                            class="font-semibold text-teal-700 hover:underline"
                        >
                            {{ p.name }}
                        </Link>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ p.sections_count }} seksi ·
                            {{ p.duration_minutes }} menit
                        </p>
                    </li>
                </ul>
            </section>

            <section class="mt-10">
                <h2 class="text-lg font-semibold">Hasil terakhir</h2>
                <p
                    v-if="grades.length === 0"
                    class="mt-2 text-sm text-slate-600"
                >
                    Belum ada riwayat tryout.
                </p>
                <ul v-else class="mt-3 divide-y rounded border bg-white">
                    <li
                        v-for="g in grades"
                        :key="g.id"
                        class="flex items-center justify-between gap-3 p-4 text-sm"
                    >
                        <div>
                            <component
                                :is="g.url ? Link : 'span'"
                                :href="g.url ?? undefined"
                                class="font-medium hover:underline"
                            >
                                {{ g.package ?? "Paket dihapus" }}
                            </component>
                            <p class="text-slate-500">{{ g.status }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold">
                                {{ g.total_raw ?? "—" }}
                            </p>
                            <p class="text-slate-500">
                                {{
                                    verdictLabel[g.verdict ?? ""] ??
                                    g.verdict ??
                                    ""
                                }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
