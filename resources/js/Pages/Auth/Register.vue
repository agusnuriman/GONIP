<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
});

const submit = () =>
    form.post("/register", {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-sm px-4 py-16">
            <h1 class="mb-6 text-2xl font-bold">Daftar GONIP</h1>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="block text-sm" for="name">Nama</label>
                    <input
                        id="name"
                        v-model="form.name"
                        required
                        autocomplete="name"
                        class="mt-1 w-full rounded border px-3 py-2"
                    />
                    <p
                        v-if="form.errors.name"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.name }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm" for="email">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="username"
                        class="mt-1 w-full rounded border px-3 py-2"
                    />
                    <p
                        v-if="form.errors.email"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm" for="password"
                        >Password (min. 8 karakter)</label
                    >
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1 w-full rounded border px-3 py-2"
                    />
                    <p
                        v-if="form.errors.password"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.password }}
                    </p>
                </div>
                <div>
                    <label class="block text-sm" for="password_confirmation"
                        >Ulangi Password</label
                    >
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1 w-full rounded border px-3 py-2"
                    />
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-teal-600 py-2 text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
                >
                    Daftar
                </button>
            </form>
            <p class="mt-4 text-sm">
                Sudah punya akun?
                <Link href="/login" class="text-teal-700 underline">Masuk</Link>
            </p>
        </div>
    </AppLayout>
</template>
