<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";

const form = useForm({});
</script>

<template>
    <div class="mx-auto max-w-md py-16 text-center">
        <h1 class="mb-4 text-2xl font-bold">Verifikasi email kamu</h1>
        <p class="mb-6 text-sm text-slate-600">
            Kami sudah mengirim link verifikasi. Cek inbox (dan folder spam)
            lalu klik link itu untuk membuka tryout.
        </p>
        <form @submit.prevent="form.post('/email/verification-notification')">
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded bg-teal-600 px-4 py-2 text-white disabled:opacity-50"
            >
                Kirim ulang link
            </button>
        </form>
    </div>
</template>
