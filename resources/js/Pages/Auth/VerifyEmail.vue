<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

/**
 * Dulu halaman ini tidak punya layout sama sekali: selama email verifikasi belum
 * benar-benar terkirim (lokal: MAIL_MAILER=log) pengunjung terjebak di sini tanpa
 * jalan keluar. Header AppLayout memberi brand dan Keluar.
 */
const form = useForm({});
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-md px-4 py-16 text-center">
            <h1 class="mb-4 text-2xl font-bold">Verifikasi email kamu</h1>
            <p class="mb-6 text-sm text-slate-600">
                Kami sudah mengirim link verifikasi. Cek inbox (dan folder spam)
                lalu klik link itu untuk membuka tryout.
            </p>
            <form
                class="mb-8"
                @submit.prevent="form.post('/email/verification-notification')"
            >
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded bg-teal-600 px-4 py-2 text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
                >
                    Kirim ulang link
                </button>
            </form>
        </div>
    </AppLayout>
</template>
