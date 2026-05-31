<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';

const loading = ref(false);

const stopStart = router.on('start', () => {
    loading.value = true;
});

const stopFinish = router.on('finish', () => {
    loading.value = false;
});

onUnmounted(() => {
    stopStart();
    stopFinish();
});
</script>

<template>
    <Transition name="nav-loader">
        <div
            v-if="loading"
            class="fixed inset-0 z-9999 flex items-center justify-center bg-black/30 backdrop-blur-sm"
        >
            <div class="flex flex-col items-center gap-3">
                <div class="relative h-12 w-12">
                    <div class="absolute inset-0 rounded-full border-4 border-white/20" />
                    <div class="absolute inset-0 animate-spin rounded-full border-4 border-transparent border-t-emerald-500" />
                </div>
                <p class="text-sm font-medium text-white">Loading…</p>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.nav-loader-enter-active,
.nav-loader-leave-active {
    transition: opacity 0.15s ease;
}
.nav-loader-enter-from,
.nav-loader-leave-to {
    opacity: 0;
}
</style>
