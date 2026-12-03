<script setup lang="ts">
import { onMounted, onUnmounted, ref } from "vue";

/**
 * Layout ujian: timer server-driven + auto-submit exam-end saat detik habis.
 * Anak (Section/Result) tetap merender kontennya sendiri.
 */
const props = defineProps<{ deadlineAt: string | null }>();
const emit = defineEmits<{ timeout: [] }>();

const remaining = ref<string | null>(null);
let timer: number | undefined;
let fired = false;

function tick() {
    if (!props.deadlineAt) return;
    const ms = new Date(props.deadlineAt).getTime() - Date.now();
    if (ms <= 0) {
        remaining.value = "00:00";
        if (!fired) {
            fired = true;
            emit("timeout");
        }
        return;
    }
    const m = Math.floor(ms / 60000);
    const s = Math.floor((ms % 60000) / 1000);
    remaining.value = `${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`;
}

onMounted(() => {
    tick();
    timer = window.setInterval(tick, 1000);
});
onUnmounted(() => window.clearInterval(timer));
</script>

<template>
    <div>
        <div
            v-if="remaining"
            class="fixed right-4 top-4 z-40 rounded bg-slate-900 px-3 py-1.5 font-mono text-sm text-white shadow"
        >
            ⏱ {{ remaining }}
        </div>
        <slot />
    </div>
</template>
