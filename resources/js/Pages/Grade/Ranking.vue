<script setup lang="ts">
import ExamLayout from "@/Layouts/ExamLayout.vue";
import { Link } from "@inertiajs/vue3";

type Row = {
    position: number;
    grade_id: number;
    name: string | null;
    mine: boolean;
    twk_raw: number | null;
    tiu_raw: number | null;
    tkp_raw: number | null;
    total_raw: number | null;
    grade_url: string | null;
};

defineProps<{
    examGroup: { id: number; name: string } | null;
    rows: Row[];
}>();
</script>

<template>
    <ExamLayout>
        <h1 class="mb-1 text-2xl font-bold">Peringkat</h1>
        <p class="mb-6 text-sm text-slate-500">
            {{ examGroup?.name ?? "—" }} · top 50 · nama peserta lain disamarkan
        </p>

        <table class="w-full border-collapse bg-white text-sm">
            <thead>
                <tr class="border-b text-left text-slate-500">
                    <th class="px-3 py-2">#</th>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2 text-right">TWK</th>
                    <th class="px-3 py-2 text-right">TIU</th>
                    <th class="px-3 py-2 text-right">TKP</th>
                    <th class="px-3 py-2 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="r in rows"
                    :key="r.grade_id"
                    class="border-b last:border-0"
                    :class="r.mine ? 'bg-emerald-50 font-semibold' : ''"
                >
                    <td class="px-3 py-2">{{ r.position }}</td>
                    <td class="px-3 py-2">
                        <Link v-if="r.grade_url" :href="r.grade_url">
                            {{ r.name }} (kamu)
                        </Link>
                        <span v-else>{{ r.name }}</span>
                    </td>
                    <td class="px-3 py-2 text-right">{{ r.twk_raw ?? 0 }}</td>
                    <td class="px-3 py-2 text-right">{{ r.tiu_raw ?? 0 }}</td>
                    <td class="px-3 py-2 text-right">{{ r.tkp_raw ?? 0 }}</td>
                    <td class="px-3 py-2 text-right">{{ r.total_raw ?? 0 }}</td>
                </tr>
                <tr v-if="rows.length === 0">
                    <td
                        colspan="6"
                        class="px-3 py-6 text-center text-slate-400"
                    >
                        Belum ada hasil final di paket ini.
                    </td>
                </tr>
            </tbody>
        </table>
    </ExamLayout>
</template>
