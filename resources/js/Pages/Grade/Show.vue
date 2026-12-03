<script setup lang="ts">
import ExamLayout from "@/Layouts/ExamLayout.vue";
import { Link } from "@inertiajs/vue3";

type ComponentRow = {
    name: string;
    score: number | null;
    min: number | null;
    pass: boolean | null;
};

defineProps<{
    grade: {
        id: number;
        status: string;
        verdict: string | null;
        tolerance_left: number | null;
    };
    examGroup: { id: number; name: string } | null;
    components: ComponentRow[];
    verdict: string | null;
    timeUsedSeconds: number | null;
    review_url: string | null;
    pdf_url: string | null;
    ranking_url: string | null;
}>();

const verdictLabel: Record<string, string> = {
    pass: "LOLOS",
    fail: "TIDAK LOLOS",
    na: "BELUM ADA AMBANG RESMI",
};

const fmtTime = (s: number | null) =>
    s === null ? "—" : `${Math.floor(s / 60)} mnt ${s % 60} dtk`;
</script>

<template>
    <ExamLayout>
        <h1 class="mb-1 text-2xl font-bold">Hasil Tryout</h1>
        <p class="mb-6 text-sm text-slate-500">
            {{ examGroup?.name ?? "—" }} · waktu dipakai
            {{ fmtTime(timeUsedSeconds) }} · tolerance tersisa
            {{ grade.tolerance_left ?? 0 }}
        </p>

        <div
            class="mb-6 rounded-lg p-4 text-center text-xl font-bold"
            :class="{
                'bg-emerald-100 text-emerald-800': verdict === 'pass',
                'bg-red-100 text-red-800': verdict === 'fail',
                'bg-amber-100 text-amber-800': !['pass', 'fail'].includes(
                    verdict ?? '',
                ),
            }"
        >
            {{ verdictLabel[verdict ?? "na"] }}
        </div>

        <div class="mb-8 space-y-3">
            <div
                v-for="c in components"
                :key="c.name"
                class="flex items-center justify-between rounded border bg-white px-4 py-3 text-sm"
            >
                <span class="font-semibold">{{ c.name }}</span>
                <span class="text-slate-600">
                    {{ c.score ?? 0 }}
                    <span v-if="c.min !== null" class="text-slate-400">
                        / ambang {{ c.min }}</span
                    >
                </span>
                <span
                    class="rounded px-2 py-0.5 text-xs font-bold"
                    :class="{
                        'bg-emerald-100 text-emerald-700': c.pass === true,
                        'bg-red-100 text-red-700': c.pass === false,
                        'bg-slate-100 text-slate-500': c.pass === null,
                    }"
                >
                    {{
                        c.pass === true
                            ? "Lolos"
                            : c.pass === false
                              ? "Gugur"
                              : "—"
                    }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 text-sm">
            <Link
                v-if="review_url"
                :href="review_url"
                class="rounded bg-slate-800 px-4 py-2 font-semibold text-white"
            >
                Review per soal
            </Link>
            <a
                v-if="pdf_url"
                :href="pdf_url"
                class="rounded border bg-white px-4 py-2 font-semibold"
            >
                Unduh PDF
            </a>
            <Link
                v-if="ranking_url"
                :href="ranking_url"
                class="rounded border bg-white px-4 py-2 font-semibold"
            >
                Peringkat
            </Link>
        </div>
    </ExamLayout>
</template>
