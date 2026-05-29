<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePwaInstall } from '@/composables/usePwaInstall';
import { Button } from '@/components/ui/button';
import { Download, X, CheckCircle2, Smartphone, Loader2 } from 'lucide-vue-next';

const { isInstallable, isInstalled, isInstalling, install, dismiss } = usePwaInstall();

const showSuccess = ref(false);

watch(isInstalled, (val) => {
    if (val) {
        showSuccess.value = true;
        setTimeout(() => { showSuccess.value = false; }, 3500);
    }
});
</script>

<template>
    <!-- ── Install prompt ─────────────────────────────────────────────── -->
    <Transition name="slide-up">
        <div
            v-if="isInstallable && !showSuccess"
            class="fixed bottom-0 left-0 right-0 z-50 sm:p-4"
        >
            <div
                class="mx-auto w-full max-w-2xl overflow-hidden
                       rounded-t-2xl border border-b-0 border-border bg-card shadow-2xl shadow-black/25
                       sm:rounded-2xl sm:border-b sm:shadow-black/20"
            >
                <!-- Top row: icon + text + (desktop buttons) + mobile dismiss -->
                <div class="flex items-start gap-3 px-4 pb-3 pt-4 sm:items-center sm:gap-4 sm:px-5 sm:py-4">
                    <!-- App icon -->
                    <div class="mt-0.5 shrink-0 rounded-xl bg-primary/10 p-2 sm:mt-0">
                        <img
                            src="/icon.png"
                            alt="TutorsArk"
                            class="h-10 w-10 rounded-lg object-contain"
                        />
                    </div>

                    <!-- Text -->
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold leading-tight text-foreground sm:text-base">
                            Install TutorsArk
                        </p>
                        <p class="mt-0.5 text-xs leading-snug text-muted-foreground sm:text-sm">
                            Get the full app experience — faster, works offline &amp; lives on your home screen.
                        </p>
                    </div>

                    <!-- Desktop: Install + Dismiss buttons (hidden on mobile) -->
                    <div class="hidden shrink-0 items-center gap-2 sm:flex">
                        <Button
                            size="sm"
                            class="gap-1.5 rounded-xl px-4 font-semibold"
                            :disabled="isInstalling"
                            @click="install"
                        >
                            <Loader2 v-if="isInstalling" class="h-3.5 w-3.5 animate-spin" />
                            <Download v-else class="h-3.5 w-3.5" />
                            {{ isInstalling ? 'Installing…' : 'Install' }}
                        </Button>
                        <Button
                            size="icon"
                            variant="ghost"
                            class="h-8 w-8 rounded-full text-muted-foreground hover:text-foreground"
                            aria-label="Dismiss"
                            @click="dismiss"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </div>

                    <!-- Mobile: dismiss X (hidden on desktop) -->
                    <Button
                        size="icon"
                        variant="ghost"
                        class="h-8 w-8 shrink-0 rounded-full text-muted-foreground hover:text-foreground sm:hidden"
                        aria-label="Dismiss"
                        @click="dismiss"
                    >
                        <X class="h-4 w-4" />
                    </Button>
                </div>

                <!-- Mobile: full-width action buttons (hidden on desktop) -->
                <div class="flex items-center gap-2 border-t border-border px-4 py-3 sm:hidden">
                    <Button
                        class="h-11 flex-1 gap-2 rounded-xl text-sm font-semibold"
                        :disabled="isInstalling"
                        @click="install"
                    >
                        <Loader2 v-if="isInstalling" class="h-4 w-4 animate-spin" />
                        <Download v-else class="h-4 w-4" />
                        {{ isInstalling ? 'Installing…' : 'Install App' }}
                    </Button>
                    <Button
                        variant="outline"
                        class="h-11 flex-1 rounded-xl text-sm"
                        @click="dismiss"
                    >
                        Not now
                    </Button>
                </div>
            </div>
        </div>
    </Transition>

    <!-- ── Success confirmation ───────────────────────────────────────── -->
    <Transition name="slide-up">
        <div
            v-if="showSuccess"
            class="fixed bottom-0 left-0 right-0 z-50 sm:p-4"
        >
            <div
                class="mx-auto flex w-full max-w-2xl items-center gap-4 px-5 py-4
                       rounded-t-2xl border border-b-0 border-green-200 bg-green-50
                       sm:rounded-2xl sm:border-b sm:shadow-lg
                       dark:border-green-800 dark:bg-green-950"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-green-100 dark:bg-green-900">
                    <CheckCircle2 class="h-5 w-5 text-green-600 dark:text-green-400" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-green-800 dark:text-green-200">Added to home screen!</p>
                    <p class="text-xs text-green-700 dark:text-green-300">
                        TutorsArk is now installed on your device.
                    </p>
                </div>
                <Smartphone class="h-5 w-5 shrink-0 text-green-500 dark:text-green-400" />
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.slide-up-enter-active,
.slide-up-leave-active {
    transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
}
.slide-up-enter-from,
.slide-up-leave-to {
    transform: translateY(110%);
    opacity: 0;
}
.slide-up-enter-to,
.slide-up-leave-from {
    transform: translateY(0);
    opacity: 1;
}
</style>

