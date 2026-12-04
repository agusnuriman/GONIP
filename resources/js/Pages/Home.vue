<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

/**
 * Halaman "/" versi terpakai. Sebelumnya hanya dua baris teks tanpa satu pun tautan,
 * sehingga pengunjung tidak punya cara menuju login — itu keluhan yang diperbaiki
 * pass ini. Prop `greeting` dipertahankan karena SmokeTest memeriksanya.
 *
 * Isi di bawah sengaja terbatas pada yang benar-benar ada di M1; toko voucher (M2)
 * masih di belakang GONIP_SHOP_OPEN=false dan tidak disebut di sini.
 */

defineProps<{ greeting: string }>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const isAdmin = computed(() => user.value?.role === "admin");

const alur = [
    {
        nomor: "01",
        judul: "Bank soal",
        isi: "Soal ditambah satu per satu atau diimport massal dari CSV. Status soal bisa dinaikturunkan tanpa dihapus, supaya riwayat nilai tetap terbaca.",
    },
    {
        nomor: "02",
        judul: "Paket ujian",
        isi: "Kumpulan soal dirakit jadi paket berdurasi dengan seksi, lalu aksesnya diberikan per peserta. Tanpa pemberian akses, paket tidak muncul di dashboard.",
    },
    {
        nomor: "03",
        judul: "Sesi tryout",
        isi: "Peserta mengerjakan per seksi dengan timer. Jawaban tersimpan saat berpindah seksi, dan koneksi terputus tidak menghapus progres.",
    },
    {
        nomor: "04",
        judul: "Nilai & ranking",
        isi: "Nilai dihitung otomatis memakai passing grade per seksi, termasuk ambang TIU/TKP. Review jawaban dan ranking per paket tersedia setelah admin merilis.",
    },
];
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-5xl px-4 py-14">
            <h1
                class="text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl"
            >
                {{ greeting }} — Tryout CPNS SKD
            </h1>
            <p class="mt-3 max-w-2xl text-slate-600">
                Mesin tryout dengan penilaian otomatis per passing grade dan
                ranking antar peserta. Daftar untuk membuat akun, masuk untuk
                mengerjakan paket yang sudah diberikan kepadamu.
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <template v-if="!user">
                    <Link
                        href="/login"
                        class="rounded bg-teal-600 px-5 py-2.5 font-medium text-white transition-colors hover:bg-teal-700"
                        >Masuk</Link
                    >
                    <Link
                        href="/register"
                        class="rounded border border-slate-300 bg-white px-5 py-2.5 font-medium text-slate-700 transition-colors hover:border-teal-600 hover:text-teal-700"
                        >Daftar</Link
                    >
                </template>
                <template v-else>
                    <Link
                        href="/user/dashboard"
                        class="rounded bg-teal-600 px-5 py-2.5 font-medium text-white transition-colors hover:bg-teal-700"
                        >Lanjut ke dashboard</Link
                    >
                    <Link
                        v-if="isAdmin"
                        href="/admin/questions"
                        class="rounded border border-slate-300 bg-white px-5 py-2.5 font-medium text-slate-700 transition-colors hover:border-teal-600 hover:text-teal-700"
                        >Kelola soal &amp; paket</Link
                    >
                </template>
            </div>

            <h2 class="mt-14 text-lg font-semibold text-slate-900">
                Alur satu siklus tryout
            </h2>
            <ol
                class="mt-4 grid gap-px overflow-hidden rounded border bg-slate-200 sm:grid-cols-2"
            >
                <li
                    v-for="langkah in alur"
                    :key="langkah.nomor"
                    class="bg-white p-5"
                >
                    <p
                        class="text-xs font-semibold tracking-wide text-teal-700"
                    >
                        {{ langkah.nomor }}
                    </p>
                    <h3 class="mt-1 font-semibold text-slate-900">
                        {{ langkah.judul }}
                    </h3>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">
                        {{ langkah.isi }}
                    </p>
                </li>
            </ol>

            <p class="mt-8 text-sm text-slate-500">
                Paket tryout hanya muncul setelah admin memberi akses ke akun
                kamu. Dashboard yang kosong berarti belum ada paket yang
                ditugaskan, bukan aplikasi rusak.
            </p>
        </div>
    </AppLayout>
</template>
