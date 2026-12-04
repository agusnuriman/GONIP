<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import AdminLayout from "@/Layouts/AdminLayout.vue";

type Exam = {
    id: number;
    title: string;
    exam_group: { id: number; name: string };
};
type Question = {
    id: number;
    materi: string | null;
    indikator: string | null;
    tingkat: string;
    tahun_acuan: number | null;
    stem: string;
    options: Record<string, string>;
    key: string;
    explanation: string | null;
    status: string;
    exam: Exam;
};

const props = defineProps<{ question: Question; exams: Exam[] }>();

const form = useForm({
    exam_id: props.question.exam.id,
    materi: props.question.materi ?? "",
    indikator: props.question.indikator ?? "",
    tingkat: props.question.tingkat,
    tahun_acuan: props.question.tahun_acuan,
    type: "pc",
    stem: props.question.stem,
    options: {
        A: props.question.options?.A ?? "",
        B: props.question.options?.B ?? "",
        C: props.question.options?.C ?? "",
        D: props.question.options?.D ?? "",
        E: props.question.options?.E ?? "",
    },
    key: props.question.key,
    explanation: props.question.explanation ?? "",
});

const submit = () =>
    form.put(`/admin/questions/${props.question.id}`, {
        onSuccess: () => window.location.assign("/admin/questions"),
    });
</script>

<template>
    <AdminLayout max="max-w-3xl">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Edit Soal #{{ question.id }}</h1>
            <Link href="/admin/questions" class="text-sm underline"
                >← Kembali</Link
            >
        </div>
        <p class="mb-4 text-sm text-slate-500">Status: {{ question.status }}</p>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid grid-cols-2 gap-3">
                <!-- Server membuang exam_id pada update (QuestionController::update), jadi
                   dropdown yang bisa diubah hanya menjanjikan hal yang tidak terjadi:
                   soal kelihatan pindah paket lalu kembali ke paket lama saat daftar
                   dimuat ulang. Dinonaktifkan supaya layarnya jujur. -->
                <select
                    v-model="form.exam_id"
                    disabled
                    class="rounded border bg-slate-100 px-2 py-2 text-slate-500"
                >
                    <option v-for="e in exams" :key="e.id" :value="e.id">
                        {{ e.exam_group.name }} — {{ e.title }}
                    </option>
                </select>
                <select v-model="form.tingkat" class="rounded border px-2 py-2">
                    <option value="sedang">Sedang</option>
                    <option value="tinggi">Tinggi</option>
                </select>
            </div>
            <p class="text-xs text-slate-500">
                Paket soal tidak bisa dipindah dari layar ini.
            </p>
            <input
                v-model="form.materi"
                placeholder="Materi"
                class="w-full rounded border px-3 py-2"
            />
            <input
                v-model="form.indikator"
                placeholder="Indikator"
                class="w-full rounded border px-3 py-2"
            />
            <textarea
                v-model="form.stem"
                rows="4"
                class="w-full rounded border px-3 py-2"
                placeholder="Stem soal…"
            />
            <p v-if="form.errors.stem" class="text-sm text-red-600">
                {{ form.errors.stem }}
            </p>
            <div
                v-for="l in ['A', 'B', 'C', 'D', 'E']"
                :key="l"
                class="flex items-center gap-2"
            >
                <label class="w-6 font-semibold">{{ l }}</label>
                <input
                    v-model="form.options[l as 'A']"
                    class="flex-1 rounded border px-3 py-2"
                />
            </div>
            <div class="flex items-center gap-3">
                <label class="text-sm">Kunci</label>
                <select v-model="form.key" class="rounded border px-2 py-2">
                    <option
                        v-for="l in ['A', 'B', 'C', 'D', 'E']"
                        :key="l"
                        :value="l"
                    >
                        {{ l }}
                    </option>
                </select>
            </div>
            <textarea
                v-model="form.explanation"
                rows="3"
                class="w-full rounded border px-3 py-2"
                placeholder="Pembahasan"
            />
            <button
                class="rounded bg-blue-700 px-5 py-2 text-white"
                type="submit"
            >
                Simpan
            </button>
        </form>
    </AdminLayout>
</template>
