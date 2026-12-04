<script setup lang="ts">
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import AdminLayout from "@/Layouts/AdminLayout.vue";

type Exam = {
    id: number;
    title: string;
    exam_group: { id: number; name: string };
};

const props = defineProps<{ exams: Exam[]; defaultExamId: number | null }>();

const page = usePage();
const flash = computed(() => page.props.flash as any);
const errors = computed<string[]>(
    () => flash.value?.import_failed ?? flash.value?.errors ?? [],
);

const form = useForm({
    exam_id: (props.defaultExamId ?? props.exams[0]?.id ?? "") as
        | number
        | string,
    file: null as File | null,
});

const onFile = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
};

const submit = () =>
    form.post("/admin/import", {
        forceFormData: true,
        onError: () => {
            form.file = null;
        },
    });
</script>

<template>
    <AdminLayout max="max-w-2xl">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Import CSV Bank Soal</h1>
            <Link href="/admin/questions" class="text-sm underline"
                >← Kembali</Link
            >
        </div>

        <p class="mb-4 text-sm text-slate-600">
            Format 13 kolom tetap:
            <code class="rounded bg-slate-100 px-1"
                >materi,indikator,tingkat,tahun_acuan,type,stem,A,B,C,D,E,key,pembahasan</code
            >. Satu baris cacat = seluruh file ditolak. Semua soal masuk sebagai
            draft.
        </p>

        <div
            v-if="errors.length"
            class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800"
        >
            <p class="mb-1 font-semibold">Import ditolak:</p>
            <ul class="list-disc pl-5">
                <li v-for="err in errors" :key="err">{{ err }}</li>
            </ul>
        </div>

        <form id="import-form" class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="block text-sm" for="exam"
                    >Masuk ke seksi ujian</label
                >
                <select
                    id="exam"
                    v-model="form.exam_id"
                    class="mt-1 w-full rounded border px-3 py-2"
                >
                    <option value="" disabled>Pilih seksi…</option>
                    <option v-for="e in exams" :key="e.id" :value="e.id">
                        {{ e.exam_group.name }} — {{ e.title }}
                    </option>
                </select>
                <p v-if="form.errors.exam_id" class="mt-1 text-sm text-red-600">
                    {{ form.errors.exam_id }}
                </p>
            </div>
            <div>
                <label class="block text-sm" for="file">File CSV</label>
                <input
                    id="file"
                    type="file"
                    accept=".csv,text/csv"
                    class="mt-1 w-full"
                    @change="onFile"
                />
                <p v-if="form.errors.file" class="mt-1 text-sm text-red-600">
                    {{ form.errors.file }}
                </p>
            </div>
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded bg-blue-700 px-5 py-2 text-white disabled:opacity-50"
            >
                {{ form.processing ? "Mengimpor…" : "Import" }}
            </button>
        </form>
    </AdminLayout>
</template>
