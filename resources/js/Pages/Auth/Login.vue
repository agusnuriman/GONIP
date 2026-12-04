<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

const form = useForm({ email: "", password: "", remember: false });

const submit = () =>
    form.post("/login", { onFinish: () => form.reset("password") });
</script>

<template>
    <AppLayout>
        <div class="mx-auto max-w-sm px-4 py-16">
            <h1 class="mb-6 text-2xl font-bold">Masuk GONIP</h1>
            <form @submit.prevent="submit" class="space-y-4">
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
                    <label class="block text-sm" for="password">Password</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-1 w-full rounded border px-3 py-2"
                    />
                    <p
                        v-if="form.errors.password"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.password }}
                    </p>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.remember" type="checkbox" /> Ingat saya
                </label>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded bg-teal-600 py-2 text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
                >
                    Masuk
                </button>
            </form>
            <p class="mt-4 text-sm">
                Belum punya akun?
                <Link href="/register" class="text-teal-700 underline"
                    >Daftar</Link
                >
            </p>
        </div>
    </AppLayout>
</template>
