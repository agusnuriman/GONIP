<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import ExamLayout from "@/Layouts/ExamLayout.vue";

type Section = {
    id: number;
    title: string;
    section_no: number;
    questions_count: number;
};
defineProps<{
    examGroup: {
        name: string;
        duration_minutes: number;
        tolerance_max: number;
        exams: Section[];
    };
}>();

const form = useForm({});
const start = () =>
    form.post(window.location.pathname + "/start", { preserveScroll: true });
</script>

<template>
    <ExamLayout>
        <h1 class="mb-2 text-2xl font-bold">{{ examGroup.name }}</h1>
        <p class="mb-6 text-sm text-slate-600">
            Durasi {{ examGroup.duration_minutes }} menit · toleransi pindah
            sesi {{ examGroup.tolerance_max }}×. Soal tampil per seksi dan tidak
            bisa dibuka ulang setelah dilewati.
        </p>
        <ul class="mb-8 space-y-1 text-sm">
            <li v-for="e in examGroup.exams" :key="e.id">
                · Seksi {{ e.section_no }} — {{ e.title }} ({{
                    e.questions_count
                }}
                soal)
            </li>
        </ul>
        <button
            class="rounded bg-blue-700 px-6 py-2.5 font-semibold text-white disabled:opacity-50"
            :disabled="form.processing"
            @click="start"
        >
            {{ form.processing ? "Mempersiapkan…" : "Mulai Ujian" }}
        </button>
    </ExamLayout>
</template>
