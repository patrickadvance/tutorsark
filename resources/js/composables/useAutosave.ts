import { computed, onUnmounted, ref, watch } from 'vue';

export interface UseAutosaveOptions {
    /** Callback invoked when an autosave fires and there is unsaved work. */
    onSave: () => void;
    /** Default interval in minutes (1–15). Defaults to 5. */
    defaultInterval?: number;
}

export function useAutosave({ onSave, defaultInterval = 5 }: UseAutosaveOptions) {
    const INTERVAL_OPTIONS = [1, 2, 3, 5, 10, 15] as const;

    const enabled       = ref(true);
    const intervalMins  = ref(Math.min(15, Math.max(1, defaultInterval)));
    const isDirty       = ref(false);
    const secondsLeft   = ref(intervalMins.value * 60);

    // Reset countdown whenever interval or toggle changes
    watch([intervalMins, enabled], () => {
        secondsLeft.value = intervalMins.value * 60;
    });

    const countdown = computed(() => {
        const m = Math.floor(secondsLeft.value / 60).toString().padStart(2, '0');
        const s = (secondsLeft.value % 60).toString().padStart(2, '0');
        return `${m}:${s}`;
    });

    const markDirty = () => { isDirty.value = true; };

    const ticker = setInterval(() => {
        if (!enabled.value) return;

        if (secondsLeft.value > 0) {
            secondsLeft.value--;
            return;
        }

        // Timer fired
        secondsLeft.value = intervalMins.value * 60;
        if (isDirty.value) {
            isDirty.value = false;
            onSave();
        }
    }, 1000);

    onUnmounted(() => clearInterval(ticker));

    return {
        enabled,
        intervalMins,
        isDirty,
        countdown,
        markDirty,
        INTERVAL_OPTIONS,
    };
}
