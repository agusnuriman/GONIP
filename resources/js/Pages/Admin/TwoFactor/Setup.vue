<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

/**
 * Halaman ini adalah gerbang panel admin: selama TOTP belum dikonfirmasi, semua
 * rute /admin diarahkan ke sini. Tanpa layout, tidak ada tombol Keluar dan tidak
 * ada jalan kembali ke dashboard, padahal user sudah pasti admin.
 */

defineProps<{
    secret: string | null;
    provisioningUri: string | null;
    confirmed: boolean;
}>();

const form = useForm({ code: "" });

const submit = () =>
    form.post("/admin/two-factor/enable", {
        preserveScroll: true,
        onFinish: () => form.reset("code"),
    });
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-md px-4 py-16">
            <h1 class="mb-2 text-2xl font-bold">
                Verifikasi Dua Langkah (TOTP)
            </h1>
            <p class="mb-6 text-sm text-slate-600">
                Tambahkan akun ini ke aplikasi authenticator (Google
                Authenticator, Aegis, 1Password), lalu masukkan kode 6 digit
                untuk mengaktifkan panel admin. Berlaku 8 jam per konfirmasi.
            </p>

            <div
                v-if="confirmed"
                class="mb-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800"
            >
                TOTP sudah aktif. Masukkan kode untuk melanjutkan sesi admin.
            </div>

            <!-- Secret hanya dikirim saat belum ter-enroll; jangan render blok kosong -->
            <div v-if="secret" class="mb-6 rounded border bg-white p-4 text-sm">
                <p class="mb-1 font-semibold">Secret manual</p>
                <code class="break-all select-all">{{ secret }}</code>
                <p class="mt-3 mb-1 font-semibold">Provisioning URI</p>
                <code class="break-all select-all text-xs">{{
                    provisioningUri
                }}</code>
            </div>

            <form class="space-y-3" @submit.prevent="submit">
                <div>
                    <label class="block text-sm" for="code">Kode 6 digit</label>
                    <input
                        id="code"
                        v-model="form.code"
                        inputmode="numeric"
                        maxlength="6"
                        autocomplete="one-time-code"
                        class="mt-1 w-full rounded border px-3 py-2 tracking-widest"
                        placeholder="123456"
                    />
                    <p
                        v-if="form.errors.code"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.code }}
                    </p>
                </div>
                <button
                    type="submit"
                    :disabled="form.processing || form.code.length !== 6"
                    class="rounded bg-teal-600 px-5 py-2 text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
                >
                    Aktifkan & masuk admin
                </button>
            </form>
        </div>
    </AppLayout>
</template>
