<script setup lang="ts">
import ExamLayout from "@/Layouts/ExamLayout.vue";
import { Link } from "@inertiajs/vue3";

type QuestionRow = {
    id: number;
    stem: string;
    options: Record<string, string> | null;
    key: string | null;
    explanation: string | null;
    indikator: string | null;
    answer: string | null;
    is_correct: boolean;
};

type Paginator = {
    data: QuestionRow[];
    links: { url: string | null; label: string; active: boolean }[];
};

defineProps<{
    grade: { id: number; total_raw: number | null; verdict: string | null };
    questions: Paginator;
}>();
</script>

<template>
    <ExamLayout>
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Review Jawaban</h1>
            <Link
                :href="`/user/grades/${grade.id}`"
                class="text-sm text-slate-500"
            >
                ← Kembali ke hasil
            </Link>
        </div>

        <div class="space-y-4">
            <div
                v-for="(q, i) in questions.data"
                :key="q.id"
                class="rounded border bg-white p-4"
                :class="q.is_correct ? 'border-emerald-300' : 'border-red-300'"
            >
                <p class="mb-2 font-semibold">
                    {{ i + 1 }}. {{ q.stem }}
                    <span
                        class="ml-2 rounded px-2 py-0.5 text-xs font-bold"
                        :class="
                            q.is_correct
                                ? 'bg-emerald-100 text-emerald-700'
                                : 'bg-red-100 text-red-700'
                        "
                    >
                        {{ q.is_correct ? "Benar" : "Salah" }}
                    </span>
                </p>
                <ul class="mb-2 space-y-1 text-sm">
                    <li
                        v-for="(text, letter) in q.options ?? {}"
                        :key="letter"
                        :class="{
                            'font-bold text-emerald-700': letter === q.key,
                            'text-red-600':
                                letter === q.answer && letter !== q.key,
                        }"
                    >
                        {{ letter }}. {{ text }}
                        <span v-if="letter === q.answer" class="text-xs"
                            >(jawabanmu)</span
                        >
                    </li>
                </ul>
                <p class="text-sm text-slate-600">
                    <span class="font-semibold">Kunci: {{ q.key ?? "—" }}</span>
                    <span v-if="q.indikator" class="ml-2 text-slate-400">
                        · Indikator: {{ q.indikator }}</span
                    >
                </p>
                <p v-if="q.explanation" class="mt-1 text-sm text-slate-600">
                    {{ q.explanation }}
                </p>
            </div>
        </div>

        <div
            v-if="questions.links.length > 2"
            class="mt-6 flex flex-wrap gap-1 text-sm"
        >
            <component
                :is="l.url ? Link : 'span'"
                v-for="(l, i) in questions.links"
                :key="i"
                :href="l.url ?? undefined"
                :only="['questions']"
                preserve-scroll
                class="cursor-pointer rounded border px-2 py-1"
                :class="l.active ? 'bg-slate-800 text-white' : 'bg-white'"
                v-html="l.label"
            />
        </div>
    </ExamLayout>
</template>
