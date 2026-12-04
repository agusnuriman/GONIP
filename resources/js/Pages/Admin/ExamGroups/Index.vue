<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, reactive, ref } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";

type PassingGrade = { id: number; year: number; track: string };
type Exam = { id: number; title: string; questions_count: number };
type ExamGroup = {
    id: number;
    name: string;
    duration_minutes: number;
    tolerance_max: number;
    shop_visible: boolean;
    active_passing_grade_id: number | null;
    lesson_category: { id: number; name: string } | null;
    exams: Exam[];
};

defineProps<{
    groups: ExamGroup[];
    passingGrades: PassingGrade[];
    lessonCategories: { id: number; name: string }[];
    lockedGrades: {
        id: number;
        user_name: string;
        group_name: string;
        section: number;
        locked_at: string | null;
    }[];
}>();

const flash = computed(() => (usePage().props.flash as any)?.ok);

const draft = reactive<Record<number, any>>({});
const saving = ref<number | null>(null);

const d = (g: ExamGroup) => {
    if (!draft[g.id]) {
        draft[g.id] = {
            name: g.name,
            duration_minutes: g.duration_minutes,
            tolerance_max: g.tolerance_max,
            shop_visible: g.shop_visible,
            active_passing_grade_id: g.active_passing_grade_id ?? "",
        };
    }
    return draft[g.id];
};

const save = (g: ExamGroup) => {
    saving.value = g.id;
    const data = d(g);
    useForm({
        ...data,
        active_passing_grade_id:
            data.active_passing_grade_id === ""
                ? null
                : data.active_passing_grade_id,
    }).put(`/admin/exam-groups/${g.id}`, {
        preserveScroll: true,
        onFinish: () => (saving.value = null),
    });
};

// Satu-satunya jalur pelepas kunci adalah Grade::release() milik admin (route
// POST /admin/grades/{grade}/release). Peserta yang terkunci hanya bisa melihat
// "Menunggu rilis admin…", jadi kendalinya harus ada di panel, bukan di kepala admin.
const release = (id: number) =>
    useForm({}).post(`/admin/grades/${id}/release`, { preserveScroll: true });
</script>

<template>
    <AdminLayout max="max-w-4xl">
        <h1 class="mb-6 text-2xl font-bold">Paket Ujian</h1>
        <p
            v-if="flash"
            class="mb-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800"
        >
            {{ flash }}
        </p>

        <section
            v-if="lockedGrades.length"
            class="mb-8 rounded border border-amber-300 bg-amber-50 p-4"
        >
            <h2 class="mb-1 font-semibold text-amber-900">
                Sesi terkunci ({{ lockedGrades.length }})
            </h2>
            <p class="mb-3 text-sm text-amber-800">
                Toleransi pindah seksi mereka habis. Peserta tidak bisa
                melanjutkan sampai kunci dilepas.
            </p>
            <ul class="space-y-2">
                <li
                    v-for="locked in lockedGrades"
                    :key="locked.id"
                    class="flex items-center justify-between gap-3 text-sm"
                >
                    <span>
                        {{ locked.user_name }} · {{ locked.group_name }} · seksi
                        {{ locked.section }} · sejak
                        {{ locked.locked_at || "—" }}
                    </span>
                    <button
                        class="rounded bg-amber-700 px-3 py-1 text-white"
                        @click="release(locked.id)"
                    >
                        Lepas kunci
                    </button>
                </li>
            </ul>
        </section>

        <div v-for="g in groups" :key="g.id" class="mb-6 rounded border p-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold">{{ g.name }}</h2>
                <span class="text-sm text-slate-500"
                    >{{ g.lesson_category?.name }} ·
                    {{ g.exams.length }} seksi</span
                >
            </div>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <label class="text-sm">
                    Nama
                    <input
                        v-model="d(g).name"
                        class="mt-1 w-full rounded border px-2 py-1.5"
                    />
                </label>
                <label class="text-sm">
                    Durasi (menit)
                    <input
                        v-model.number="d(g).duration_minutes"
                        type="number"
                        min="1"
                        class="mt-1 w-full rounded border px-2 py-1.5"
                    />
                </label>
                <label class="text-sm">
                    Toleransi maks
                    <input
                        v-model.number="d(g).tolerance_max"
                        type="number"
                        min="0"
                        max="30"
                        class="mt-1 w-full rounded border px-2 py-1.5"
                    />
                </label>
                <label class="text-sm">
                    Ambang batas aktif
                    <select
                        v-model="d(g).active_passing_grade_id"
                        class="mt-1 w-full rounded border px-2 py-1.5"
                    >
                        <option value="">— ikuti tahun sesi —</option>
                        <option
                            v-for="pg in passingGrades"
                            :key="pg.id"
                            :value="pg.id"
                        >
                            {{ pg.year }} · {{ pg.track }}
                        </option>
                    </select>
                </label>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="d(g).shop_visible" type="checkbox" /> Tampil
                    di toko
                </label>
                <button
                    class="rounded bg-blue-700 px-4 py-1.5 text-sm text-white disabled:opacity-50"
                    :disabled="saving === g.id"
                    @click="save(g)"
                >
                    Simpan
                </button>
            </div>
            <ul class="mt-3 space-y-1 text-sm text-slate-600">
                <li v-for="e in g.exams" :key="e.id">
                    · {{ e.title }} ({{ e.questions_count }} soal)
                </li>
            </ul>
        </div>
    </AdminLayout>
</template>
