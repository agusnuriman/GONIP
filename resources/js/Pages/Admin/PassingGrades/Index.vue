<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, reactive } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";

type Grade = {
    id: number;
    year: number;
    track: string;
    twk_min: number | null;
    tiu_min: number | null;
    tkp_min: number | null;
    total_min: number | null;
    source_rule: string | null;
};

const props = defineProps<{ grades: Grade[] }>();

const flash = computed(() => (usePage().props.flash as any)?.ok);

const draft = reactive<Record<number, any>>({});
const d = (g: Grade) => {
    if (!draft[g.id]) {
        draft[g.id] = {
            twk_min: g.twk_min,
            tiu_min: g.tiu_min,
            tkp_min: g.tkp_min,
            total_min: g.total_min,
            source_rule: g.source_rule ?? "",
        };
    }
    return draft[g.id];
};

const save = (g: Grade) => {
    const data = d(g);
    useForm({
        twk_min: data.twk_min === "" ? null : data.twk_min,
        tiu_min: data.tiu_min === "" ? null : data.tiu_min,
        tkp_min: data.tkp_min === "" ? null : data.tkp_min,
        total_min: data.total_min === "" ? null : data.total_min,
        source_rule: data.source_rule,
    }).put(`/admin/passing-grades/${g.id}`, { preserveScroll: true });
};
</script>

<template>
    <AdminLayout max="max-w-4xl">
        <h1 class="mb-6 text-2xl font-bold">Ambang Batas Lulus</h1>
        <p
            v-if="flash"
            class="mb-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800"
        >
            {{ flash }}
        </p>
        <p class="mb-4 text-sm text-slate-600">
            Nilai kosong berarti tidak ada ambang per komponen untuk jalur
            tersebut. Sumber: KepmenPANRB 674/2026.
        </p>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="py-2 pr-2">Tahun</th>
                    <th class="py-2 pr-2">Jalur</th>
                    <th class="py-2 pr-2">TWK</th>
                    <th class="py-2 pr-2">TIU</th>
                    <th class="py-2 pr-2">TKP</th>
                    <th class="py-2 pr-2">Total</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="g in props.grades" :key="g.id" class="border-b">
                    <td class="py-2 pr-2">{{ g.year }}</td>
                    <td class="py-2 pr-2">{{ g.track }}</td>
                    <td class="py-2 pr-2 w-24">
                        <input
                            v-model.number="d(g).twk_min"
                            type="number"
                            min="0"
                            class="w-full rounded border px-2 py-1"
                        />
                    </td>
                    <td class="py-2 pr-2 w-24">
                        <input
                            v-model.number="d(g).tiu_min"
                            type="number"
                            min="0"
                            class="w-full rounded border px-2 py-1"
                        />
                    </td>
                    <td class="py-2 pr-2 w-24">
                        <input
                            v-model.number="d(g).tkp_min"
                            type="number"
                            min="0"
                            class="w-full rounded border px-2 py-1"
                        />
                    </td>
                    <td class="py-2 pr-2 w-24">
                        <input
                            v-model.number="d(g).total_min"
                            type="number"
                            min="0"
                            class="w-full rounded border px-2 py-1"
                        />
                    </td>
                    <td class="py-2">
                        <button
                            class="rounded bg-blue-700 px-3 py-1 text-white"
                            @click="save(g)"
                        >
                            Simpan
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </AdminLayout>
</template>
