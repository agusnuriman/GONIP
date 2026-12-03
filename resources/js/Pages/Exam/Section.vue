<script setup lang="ts">
import ExamLayout from "@/Layouts/ExamLayout.vue";
import Shell from "@/Pages/Exam/Shell.vue";
import {
    computed,
    onBeforeUnmount,
    onMounted,
    reactive,
    ref,
    watch,
} from "vue";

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

// Buffer jawaban persisten antar reload (Review Focus: koneksi putus). Dipulihkan di
// setup, bukan di onMounted: Shell adalah anak, jadi onMounted-nya jalan lebih dulu
// daripada induknya. Bila halaman dibuka saat deadline sudah lewat, tick() langsung
// emit("timeout") dan submitExam() membaca `answers` yang masih kosong — sesi dinilai 0
// padahal jawabannya ada di localStorage.
const bufferKey = `gonip:grade:${props.grade.id}`;
try {
    const saved = JSON.parse(localStorage.getItem(bufferKey) || "{}");
    if (saved && typeof saved === "object") {
        for (const [id, letter] of Object.entries(saved)) {
            if (typeof letter === "string") answers[Number(id)] = letter;
        }
    }
} catch {
    /* buffer rusak → mulai kosong */
}

// Buffer memuat satu attempt penuh (semua seksi) karena exam-end mengirim semuanya
// sekaligus; penghitung di layar hanya untuk seksi yang sedang dibuka.
const sectionIds = computed(() => new Set(props.questions.map((q) => q.id)));
const answeredCount = computed(() =>
    Object.keys(answers).filter((id) => sectionIds.value.has(Number(id))).length,
);

// tolerance + lock + state submit
const locked = ref(false);
const toleranceLeft = ref(props.grade.tolerance_left);
let submitted = false;
const decrementUrl = `/user/exams/${props.exam.id}/grades/${props.grade.id}/decrement-tolerance`;
const unblockedUrl = `/user/exam-groups/${props.grade.exam_group_id}/grades/${props.grade.id}/unblocked`;

const csrf = () =>
    document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute("content") || "";

// tiap perubahan ditulis balik, jadi reload tidak menghapus jawaban
watch(answers, (a) => localStorage.setItem(bufferKey, JSON.stringify(a)), {
    deep: true,
});

const examEndUrl = `/user/exams/${props.exam.id}/grades/${props.grade.id}/exam-end`;
const submitError = ref<string | null>(null);
async function submitExam() {
    if (submitted) return;
    submitted = true;
    try {
        const res = await fetch(examEndUrl, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrf(),
            },
            body: JSON.stringify({ answers }),
            credentials: "same-origin",
            keepalive: true,
        });
        // hanya navigasi kalau server menerima; 4xx berarti belum ternilai
        if (!res.ok) {
            submitted = false;
            submitError.value =
                res.status === 409
                    ? "Sesi sudah ditutup di server. Muat ulang halaman hasil."
                    : `Penilaian ditolak server (${res.status}). Coba lagi.`;
            return;
        }
        // attempt selesai: buffer ditinggalkan = kunci localStorage yatim per percobaan
        // dan jawaban lama bisa muncul kembali bila grade yang sama dibuka lagi
        localStorage.removeItem(bufferKey);
        clearPendingViolation();
        window.location.href = `/user/grades/${props.grade.id}`;
    } catch {
        submitted = false;
        submitError.value =
            "Gagal mengirim jawaban. Periksa koneksi, coba lagi.";
    }
}

// Pelanggaran yang terjadi tanpa koneksi harus tetap sampai ke server. Browser tidak
// mengirim event "offline" bila halaman sudah dimuat dalam keadaan offline, dan fetch
// yang gagal diam-diam berarti toleransi tidak pernah terpotong sama sekali. Tandai,
// kirim ulang begitu koneksi kembali; server tetap idempoten per window 60 detik.
const pendingKey = `${bufferKey}:pending-violation`;
let pendingViolation = localStorage.getItem(pendingKey) !== null;

function markPendingViolation() {
    pendingViolation = true;
    localStorage.setItem(pendingKey, String(Date.now()));
}

function clearPendingViolation() {
    pendingViolation = false;
    localStorage.removeItem(pendingKey);
}

function reportHeartbeat() {
    if (locked.value || submitted) return;
    fetch(decrementUrl, {
        method: "POST",
        headers: { "X-CSRF-TOKEN": csrf() },
        keepalive: true,
        credentials: "same-origin",
    })
        .then(async (res) => {
            // request tiba di server → pelanggaran tercatat, atau ditolak karena window
            // 60 detik yang sama. Dua-duanya berarti tidak ada yang perlu diulang.
            clearPendingViolation();
            if (!res.ok) return;
            const body = await res.json();
            // respons server menang: kunci di server → layar kunci lokal
            if (typeof body?.tolerance_left === "number") {
                toleranceLeft.value = body.tolerance_left;
            }
            if (body?.locked) enterLocked();
        })
        .catch(markPendingViolation);
}

// pindah tab / koneksi putus → lapor ke server (decrement keepalive)
function onVisibility() {
    if (document.visibilityState === "hidden") reportHeartbeat();
}
function onOffline() {
    reportHeartbeat();
}
function onOnline() {
    if (pendingViolation) reportHeartbeat();
}
onMounted(() => {
    document.addEventListener("visibilitychange", onVisibility);
    window.addEventListener("offline", onOffline);
    window.addEventListener("online", onOnline);
    // ada tanda yang belum terkirim dari kunjungan sebelumnya saat koneksi sudah hidup
    if (pendingViolation && navigator.onLine) reportHeartbeat();
});
onBeforeUnmount(() => {
    document.removeEventListener("visibilitychange", onVisibility);
    window.removeEventListener("offline", onOffline);
    window.removeEventListener("online", onOnline);
});

// pindah sesi biasa TIDAK mengonsumsi tolerance — decrement hanya untuk
// pindah tab / offline / timer habis (kontrak Task 7 & spec).
let poll: number | undefined;

async function nextSection() {
    if (!props.nextSectionUrl) return;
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
</script>

<template>
    <ExamLayout>
        <Shell :deadline-at="grade.deadline_at" @timeout="submitExam">
            <div
                v-if="locked"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/95 text-white"
            >
                <div class="max-w-sm text-center">
                    <p class="mb-2 text-xl font-bold">Sesi Dikunci</p>
                    <p class="mb-4 text-sm text-slate-300">
                        Toleransi pindah sesi habis. Hubungi admin untuk
                        dibolehkan melanjutkan — halaman ini memeriksa otomatis.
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
                <p v-if="submitError" class="text-sm font-medium text-red-600">
                    {{ submitError }}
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
                    class="rounded bg-emerald-700 px-5 py-2 text-white disabled:opacity-50"
                    :disabled="locked || submitted"
                    @click="submitExam"
                >
                    Selesai &amp; Nilai
                </button>
            </div>
        </Shell>
    </ExamLayout>
</template>
