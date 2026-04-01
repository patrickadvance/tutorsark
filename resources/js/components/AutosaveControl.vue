<template>
    <label class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-1.5 text-xs select-none">
        <Switch v-model:model-value="enabled" />
        <span class="text-muted-foreground">Autosave</span>

        <template v-if="enabled">
            <span class="text-muted-foreground/50">&middot;</span>

            <!-- Interval picker -->
            <select
                v-model.number="intervalMins"
                class="cursor-pointer bg-transparent text-xs text-muted-foreground focus:outline-none"
                title="Autosave interval"
            >
                <option v-for="m in INTERVAL_OPTIONS" :key="m" :value="m">{{ m }} min</option>
            </select>

            <!-- Countdown -->
            <span class="tabular-nums text-muted-foreground/60">&middot; {{ countdown }}</span>
        </template>
    </label>
</template>

<script setup lang="ts">
import { Switch } from '@/components/ui/switch';
import { useAutosave } from '@/composables/useAutosave';

const props = withDefaults(defineProps<{
    /** Called when the timer fires and there is unsaved work. */
    onSave: () => void;
    /** Default autosave interval in minutes (1–15). Defaults to 5. */
    defaultInterval?: number;
}>(), {
    defaultInterval: 5,
});

const { enabled, intervalMins, countdown, markDirty, INTERVAL_OPTIONS } = useAutosave({
    onSave: props.onSave,
    defaultInterval: props.defaultInterval,
});

defineExpose({ markDirty, enabled, intervalMins });
</script>
