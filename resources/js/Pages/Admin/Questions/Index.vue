<script setup lang="ts">
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";

type Exam = {
    id: number;
    title: string;
    exam_group: { id: number; name: string };
};
type Question = {
    id: number;
    stem: string;
    materi: string | null;
    tingkat: string;
    status: string;
    key: string;
    options: Record<string, string>;
    exam: Exam;
};

const props = defineProps<{
    questions: {
        data: Question[];
        links: { url: string; label: string; active: boolean }[];
    };
    exams: Exam[];
    filters: { exam_id: number | null };
}>();

const page = usePage();
const flash = computed(() => page.props.flash as any);

const emptyForm = () => ({
    exam_id: props.exams[0]?.id ?? "",
    materi: "",
    tingkat: "sedang",
    type: "pc",
    stem: "",
    options: { A: "", B: "", C: "", D: "", E: "" },
    key: "A",
});
const showCreate = ref(false);
const form = useForm(emptyForm());

const store = () =>
    form.post("/admin/questions", {
        onSuccess: () => {
            form.reset("stem");
            showCreate.value = false;
        },
    });

const remove = (q: Question) => {
    if (confirm("Hapus soal ini?")) {
        useForm({}).delete(`/admin/questions/${q.id}`);
    }
};

// Jalur PUT /admin/questions/{id}/status sudah ada di server dan merupakan satu-satunya
// cara draft hasil import masuk ke ujian. Tanpa tombolnya, bank soal terisi tapi paket
// tetap kosong dan tidak ada yang memberi tahu admin.
const togglePublish = (q: Question) =>
    useForm({
        status: q.status === "published" ? "draft" : "published",
    }).put(`/admin/questions/${q.id}/status`, { preserveScroll: true });
</script>

<template>
    <div class="mx-auto max-w-5xl py-10">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold">Bank Soal</h1>
            <div class="flex gap-3 text-sm">
                <Link href="/admin/import" class="underline">Import CSV</Link>
                <Link href="/admin/exam-groups" class="underline"
                    >Paket Ujian</Link
                >
                <Link href="/admin/passing-grades" class="underline"
                    >Ambang Batas</Link
                >
                <button
                    class="rounded bg-slate-900 px-3 py-1.5 text-white"
                    @click="showCreate = !showCreate"
                >
                    + Soal
                </button>
            </div>
        </div>

        <p
            v-if="flash?.ok"
            class="mb-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800"
        >
            {{ flash.ok }}
        </p>

        <form v-if="showCreate" class="mb-8 space-y-3 rounded border p-4">
            <div class="grid grid-cols-2 gap-3">
                <select
                    v-model="form.exam_id"
                    class="rounded border px-2 py-1.5"
                >
                    <option v-for="e in exams" :key="e.id" :value="e.id">
                        {{ e.exam_group.name }} — {{ e.title }}
                    </option>
                </select>
                <select
                    v-model="form.tingkat"
                    class="rounded border px-2 py-1.5"
                >
                    <option value="sedang">Sedang</option>
                    <option value="tinggi">Tinggi</option>
                </select>
            </div>
            <input
                v-model="form.materi"
                placeholder="Materi"
                class="w-full rounded border px-3 py-2"
            />
            <textarea
                v-model="form.stem"
                placeholder="Stem soal…"
                rows="3"
                class="w-full rounded border px-3 py-2"
            />
            <p v-if="form.errors.stem" class="text-sm text-red-600">
                {{ form.errors.stem }}
            </p>
            <div class="grid grid-cols-1 gap-2">
                <div
                    v-for="l in ['A', 'B', 'C', 'D', 'E']"
                    :key="l"
                    class="flex items-center gap-2"
                >
                    <label class="w-6 text-sm font-semibold">{{ l }}</label>
                    <input
                        v-model="form.options[l as 'A']"
                        class="flex-1 rounded border px-3 py-1.5"
                    />
                </div>
            </div>
            <div class="flex items-center gap-3">
                <label class="text-sm">Kunci</label>
                <select v-model="form.key" class="rounded border px-2 py-1.5">
                    <option
                        v-for="l in ['A', 'B', 'C', 'D', 'E']"
                        :key="l"
                        :value="l"
                    >
                        {{ l }}
                    </option>
                </select>
                <button
                    type="submit"
                    class="ml-auto rounded bg-blue-700 px-4 py-1.5 text-white"
                    @click.prevent="store"
                >
                    Simpan draft
                </button>
            </div>
        </form>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b text-left">
                    <th class="py-2 pr-2">Soal</th>
                    <th class="py-2 pr-2">Paket</th>
                    <th class="py-2 pr-2">Tingkat</th>
                    <th class="py-2 pr-2">Status</th>
                    <th class="py-2 pr-2">Key</th>
                    <th class="py-2">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="q in questions.data"
                    :key="q.id"
                    class="border-b align-top"
                >
                    <td class="py-2 pr-2 max-w-md">
                        {{ q.stem.slice(0, 120) }}
                    </td>
                    <td class="py-2 pr-2">
                        {{ q.exam?.exam_group?.name }} / {{ q.exam?.title }}
                    </td>
                    <td class="py-2 pr-2">{{ q.tingkat }}</td>
                    <td class="py-2 pr-2">{{ q.status }}</td>
                    <td class="py-2 pr-2">{{ q.key }}</td>
                    <td class="py-2 space-x-2">
                        <button
                            class="underline"
                            @click="togglePublish(q)"
                        >
                            {{
                                q.status === "published"
                                    ? "Jadikan draft"
                                    : "Publikasikan"
                            }}
                        </button>
                        <Link
                            :href="`/admin/questions/${q.id}/edit`"
                            class="underline"
                            >Edit</Link
                        >
                        <button
                            class="text-red-600 underline"
                            @click="remove(q)"
                        >
                            Hapus
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <nav class="mt-6 flex gap-1">
            <template v-for="link in questions.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="rounded px-2 py-1 text-sm"
                    :class="link.active ? 'bg-slate-900 text-white' : 'border'"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="px-2 py-1 text-sm text-slate-400"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
