<script setup lang="ts">
import { computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";

/**
 * Header global. Sebelum ada layout ini, hanya halaman ujian (ExamLayout) yang
 * punya tombol Keluar; Dashboard dan halaman admin tidak punya cara berpindah
 * sama sekali, sehingga situs terlihat seperti jalan buntu.
 *
 * Nama, email, dan role datang dari props auth yang dibagikan
 * HandleInertiaRequests — Inertia tidak membagikannya secara bawaan.
 */

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);

const isAdmin = computed(() => user.value?.role === "admin");

// Halaman Masuk/Daftar sudah menawarkan dirinya sendiri di badan halaman;
// mengulangnya di header hanya membingungkan.
const onAuthPage = computed(() =>
    ["Auth/Login", "Auth/Register"].includes(page.component),
);

const currentPath = computed(() => page.url.split("?")[0]);
const isActive = (prefix: string) => currentPath.value.startsWith(prefix);

const logout = () =>
    router.visit("/logout", { method: "post", preserveState: false });
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b bg-white">
            <div
                class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3"
            >
                <Link href="/" class="font-semibold text-slate-900">GONIP</Link>

                <nav
                    v-if="user"
                    aria-label="Menu utama"
                    class="flex items-center gap-5 text-sm"
                >
                    <Link
                        href="/user/dashboard"
                        class="py-2 transition-colors"
                        :class="
                            isActive('/user/dashboard')
                                ? 'font-semibold text-teal-700'
                                : 'text-slate-600 hover:text-teal-700'
                        "
                        >Dashboard</Link
                    >
                    <Link
                        v-if="isAdmin"
                        href="/admin/questions"
                        class="py-2 transition-colors"
                        :class="
                            isActive('/admin')
                                ? 'font-semibold text-teal-700'
                                : 'text-slate-600 hover:text-teal-700'
                        "
                        >Kelola</Link
                    >
                </nav>

                <div class="ml-auto flex items-center gap-5 text-sm">
                    <template v-if="user">
                        <span class="hidden text-slate-500 sm:inline">
                            {{ user.email }}
                        </span>
                        <button
                            type="button"
                            class="py-2 text-slate-500 transition-colors hover:text-red-700"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </template>
                    <template v-else-if="!onAuthPage">
                        <Link
                            href="/login"
                            class="py-2 text-slate-600 transition-colors hover:text-teal-700"
                            >Masuk</Link
                        >
                        <Link
                            href="/register"
                            class="rounded bg-teal-600 px-3 py-2 font-medium text-white transition-colors hover:bg-teal-700"
                            >Daftar</Link
                        >
                    </template>
                </div>
            </div>
        </header>

        <main><slot /></main>
    </div>
</template>
