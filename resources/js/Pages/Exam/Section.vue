<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ExamLayout from "@/Layouts/ExamLayout.vue";
import { computed, onBeforeUnmount, onMounted, reactive, ref } from "vue";

type Question = {
    id: number;
    stem: string;
    options: Record<string, string>;
    materi: string | null;
};

const props = defineProps<{
    exam: {
        id: number;
        title: string;
        section_no: number;
        lesson_category: string | null;
    };
    grade: {
        id: number;
        tolerance_left: number;
        deadline_at: string | null;
        current_section: number;
    };
    questions: Question[];
    nextSectionUrl: string | null;
}>();

const answers = reactive<Record<number, string>>({});
const answeredCount = computed(() => Object.keys(answers).length);

// countdown ke deadline_at (display only; penegakan waktu di server, Task 7)
const now = ref(Date.now());
let timer: number | undefined;
onMounted(
    () => (timer = window.setInterval(() => (now.value = Date.now()), 1000)),
);
onBeforeUnmount(() => window.clearInterval(timer));

const remaining = computed(() => {
    if (!props.grade.deadline_at) return null;
    const ms = new Date(props.grade.deadline_at).getTime() - now.value;
    if (ms <= 0) return "00:00";
    const m = Math.floor(ms / 60000);
    const s = Math.floor((ms % 60000) / 1000);
    return `${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
});
</script>

<template>
    <ExamLayout>
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold">{{ exam.title }}</h1>
                <p class="text-sm text-slate-500">
                    Seksi {{ exam.section_no }} ·
                    {{ exam.lesson_category ?? "—" }} · toleransi tersisa
                    {{ grade.tolerance_left }}
                </p>
            </div>
            <div
                v-if="remaining"
                class="rounded bg-slate-900 px-3 py-1.5 font-mono text-sm text-white"
            >
                ⏱ {{ remaining }}
            </div>
        </div>

        <div class="space-y-6">
            <div
                v-for="(q, i) in questions"
                :key="q.id"
                class="rounded border bg-white p-4"
            >
                <p class="mb-3 font-medium">{{ i + 1 }}. {{ q.stem }}</p>
                <label
                    v-for="l in ['A', 'B', 'C', 'D', 'E']"
                    :key="l"
                    class="mb-1 flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 hover:bg-slate-50"
                >
                    <input
                        type="radio"
                        :name="`q-${q.id}`"
                        :value="l"
                        v-model="answers[q.id]"
                    />
                    <span class="font-semibold">{{ l }}</span>
                    <span>{{ q.options?.[l] }}</span>
                </label>
            </div>
        </div>

        <div class="mt-8 flex items-center justify-between border-t pt-4">
            <p class="text-sm text-slate-500">
                {{ answeredCount }}/{{ questions.length }} dijawab
            </p>
            <Link
                v-if="nextSectionUrl"
                :href="nextSectionUrl"
                class="rounded bg-blue-700 px-5 py-2 text-white"
            >
                Seksi Berikutnya →
            </Link>
            <button
                v-else
                disabled
                class="cursor-not-allowed rounded bg-slate-300 px-5 py-2 text-slate-600"
                title="Selesai & nilai dibuka di Task 8"
            >
                Selesai
            </button>
        </div>
    </ExamLayout>
</template>
