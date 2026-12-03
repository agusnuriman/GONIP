<script setup lang="ts">
defineProps<{ greeting: string }>();
</script>

<template>
    <main class="flex min-h-screen items-center justify-center">
        <div class="text-center">
            <h1 class="text-4xl font-bold tracking-tight text-teal-700">
                {{ greeting }}
            </h1>
            <p class="mt-2 text-gray-600">Tryout CPNS — mesin siap dibangun.</p>
        </div>
    </main>
</template>
