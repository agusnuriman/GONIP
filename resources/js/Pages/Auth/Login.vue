<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";

const form = useForm({ email: "", password: "", remember: false });

const submit = () =>
    form.post("/login", { onFinish: () => form.reset("password") });
</script>

<template>
    <div class="mx-auto max-w-sm py-16">
        <h1 class="mb-6 text-2xl font-bold">Masuk GONIP</h1>
        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label class="block text-sm" for="email">Email</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="mt-1 w-full rounded border px-3 py-2"
                />
                <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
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
                    class="mt-1 w-full rounded border px-3 py-2"
                />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="form.remember" type="checkbox" /> Ingat saya
            </label>
            <button
                type="submit"
                :disabled="form.processing"
                class="w-full rounded bg-teal-600 py-2 text-white disabled:opacity-50"
            >
                Masuk
            </button>
        </form>
        <p class="mt-4 text-sm">
            Belum punya akun? <a href="/#register" class="underline">Daftar</a>
        </p>
    </div>
</template>
