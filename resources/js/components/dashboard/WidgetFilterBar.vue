<script setup lang="ts">
/**
 * WidgetFilterBar — global "quick-set" filter above the widget grid.
 *
 * Injects the WidgetFilterContext provided by WidgetGrid and exposes
 * Session + Term dropdowns. Changing a value here resets ALL filterable
 * widgets to the new selection. Each widget also has its own per-card
 * selector that can override independently.
 */
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { WIDGET_FILTER_KEY } from '@/composables/useWidgetContext';
import { computed, inject } from 'vue';

const {
    sessions,
    globalTerms,
    globalSessionId,
    globalTermId,
    setGlobalSession,
    setGlobalTerm,
} = inject(WIDGET_FILTER_KEY)!;

// shadcn-vue Select requires string values.
const selectedSession = computed(() =>
    globalSessionId.value != null ? String(globalSessionId.value) : '',
);
const selectedTerm = computed(() =>
    globalTermId.value != null ? String(globalTermId.value) : '',
);

const onSessionChange = (val: unknown) => { if (val != null) setGlobalSession(Number(val)); };
const onTermChange    = (val: unknown) => { if (val != null) setGlobalTerm(Number(val)); };
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <div class="flex items-center gap-2">
            <span class="shrink-0 text-xs font-medium text-muted-foreground">Session</span>
            <Select :model-value="selectedSession" @update:model-value="onSessionChange">
                <SelectTrigger class="h-8 w-44 text-xs">
                    <SelectValue placeholder="Select session" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="s in sessions"
                        :key="s.id"
                        :value="String(s.id)"
                        class="text-xs"
                    >
                        {{ s.name }}
                        <span
                            v-if="s.status === 'active'"
                            class="ml-1.5 text-[10px] font-semibold text-green-600"
                        >● active</span>
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>

        <div v-if="globalTerms.length > 0" class="flex items-center gap-2">
            <span class="shrink-0 text-xs font-medium text-muted-foreground">Term</span>
            <Select :model-value="selectedTerm" @update:model-value="onTermChange">
                <SelectTrigger class="h-8 w-36 text-xs">
                    <SelectValue placeholder="Select term" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="t in globalTerms"
                        :key="t.id"
                        :value="String(t.id)"
                        class="text-xs"
                    >
                        {{ t.name }}
                        <span
                            v-if="t.status === 'active'"
                            class="ml-1.5 text-[10px] font-semibold text-green-600"
                        >● active</span>
                    </SelectItem>
                </SelectContent>
            </Select>
        </div>
    </div>
</template>
