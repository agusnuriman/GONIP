<script setup lang="ts">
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
        exam_group_id: number;
        tolerance_left: number;
        deadline_at: string | null;
        current_section: number;
    };
    questions: Question[];
    nextSectionUrl: string | null;
}>();

const answers = reactive<Record<number, string>>({});
const answeredCount = computed(() => Object.keys(answers).length);

// tolerance + lock: POST decrement sebelum pindah sesi (fetch keepalive, JSON)
const locked = ref(false);
const toleranceLeft = ref(props.grade.tolerance_left);
const decrementUrl = `/user/exams/${props.exam.id}/grades/${props.grade.id}/decrement-tolerance`;
const unblockedUrl = `/user/exam-groups/${props.grade.exam_group_id}/grades/${props.grade.id}/unblocked`;
let poll: number | undefined;

async function nextSection() {
    if (!props.nextSectionUrl) return;
    try {
        const res = await fetch(decrementUrl, {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": document
                    .querySelector('meta[name="csrf-token"]')
                    ?.getAttribute("content"),
            },
            keepalive: true,
        });
        if (res.status === 423 || res.status === 422) {
            const body = await res.json().catch(() => null);
            if (body?.locked || toleranceLeft.value <= 0) return enterLocked();
        }
        if (res.ok) {
            const body = await res.json();
            toleranceLeft.value = body.tolerance_left;
            if (body.locked) return enterLocked();
        }
    } catch {
        /* koneksi putus → tetap lanjut, server yang penegak */
    }
    window.location.href = props.nextSectionUrl;
}

function enterLocked() {
    locked.value = true;
    poll = window.setInterval(async () => {
        try {
            const res = await fetch(unblockedUrl, {
                credentials: "same-origin",
            });
            const body = await res.json();
            if (body?.unlocked) {
                window.clearInterval(poll);
                window.location.reload();
            }
        } catch {
            /* coba lagi pada tick berikutnya */
        }
    }, 5000);
}

onBeforeUnmount(() => window.clearInterval(poll));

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
        <div
            v-if="locked"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/95 text-white"
        >
            <div class="max-w-sm text-center">
                <p class="mb-2 text-xl font-bold">Sesi Dikunci</p>
                <p class="mb-4 text-sm text-slate-300">
                    Toleransi pindah sesi habis. Hubungi admin untuk dibolehkan
                    melanjutkan — halaman ini memeriksa otomatis.
                </p>
                <p class="text-xs text-slate-400">Menunggu rilis admin…</p>
            </div>
        </div>

        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold">{{ exam.title }}</h1>
                <p class="text-sm text-slate-500">
                    Seksi {{ exam.section_no }} ·
                    {{ exam.lesson_category ?? "—" }} · toleransi tersisa
                    {{ toleranceLeft }}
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
            <button
                v-if="nextSectionUrl"
                class="rounded bg-blue-700 px-5 py-2 text-white disabled:opacity-50"
                :disabled="locked"
                @click="nextSection"
            >
                Seksi Berikutnya →
            </button>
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
