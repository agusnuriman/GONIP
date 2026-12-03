<script setup lang="ts">
import { router } from "@inertiajs/vue3";

const logout = () =>
    router.visit("/logout", { method: "post", preserveState: false });
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="border-b bg-white">
            <div
                class="mx-auto flex max-w-4xl items-center justify-between px-4 py-3"
            >
                <span class="font-bold">GONIP — Ujian</span>
                <button class="text-sm text-slate-500" @click="logout">
                    Keluar
                </button>
            </div>
        </header>
        <main class="mx-auto max-w-4xl px-4 py-8">
            <slot />
        </main>
    </div>
</template>
