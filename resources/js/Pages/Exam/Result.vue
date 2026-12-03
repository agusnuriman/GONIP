<script setup lang="ts">
import ExamLayout from "@/Layouts/ExamLayout.vue";

defineProps<{
    grade: {
        id: number;
        status: string;
        verdict: string | null;
        total_raw: number | null;
        twk_raw: number | null;
        tiu_raw: number | null;
        tkp_raw: number | null;
        submitted_at: string | null;
    };
    examGroup: { id: number; name: string } | null;
}>();

const verdictLabel: Record<string, string> = {
    pass: "LOLOS",
    fail: "TIDAK LOLOS",
    na: "BELUM ADA AMBANG RESMI",
};
</script>

<template>
    <ExamLayout>
        <h1 class="mb-1 text-2xl font-bold">Hasil Tryout</h1>
        <p class="mb-6 text-sm text-slate-500">
            {{ examGroup?.name ?? "—" }} · dikirim
            {{
                grade.submitted_at
                    ? new Date(grade.submitted_at).toLocaleString("id-ID")
                    : "—"
            }}
        </p>

        <div
            class="mb-6 rounded-lg p-4 text-center text-xl font-bold"
            :class="{
                'bg-emerald-100 text-emerald-800': grade.verdict === 'pass',
                'bg-red-100 text-red-800': grade.verdict === 'fail',
                'bg-amber-100 text-amber-800': !['pass', 'fail'].includes(
                    grade.verdict ?? '',
                ),
            }"
        >
            {{ verdictLabel[grade.verdict ?? "na"] }}
        </div>

        <div class="mb-8 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div class="rounded border bg-white p-4">
                <p class="text-slate-500">TWK</p>
                <p class="text-2xl font-bold">{{ grade.twk_raw ?? 0 }}</p>
            </div>
            <div class="rounded border bg-white p-4">
                <p class="text-slate-500">TIU</p>
                <p class="text-2xl font-bold">{{ grade.tiu_raw ?? 0 }}</p>
            </div>
            <div class="rounded border bg-white p-4">
                <p class="text-slate-500">TKP</p>
                <p class="text-2xl font-bold">{{ grade.tkp_raw ?? 0 }}</p>
            </div>
            <div class="rounded border bg-white p-4">
                <p class="text-slate-500">Total</p>
                <p class="text-2xl font-bold">{{ grade.total_raw ?? 0 }}</p>
            </div>
        </div>

        <p class="text-sm text-slate-500">
            Pembahasan per soal dan peringkat dibuka setelah modul review (Task
            9).
        </p>
    </ExamLayout>
</template>
