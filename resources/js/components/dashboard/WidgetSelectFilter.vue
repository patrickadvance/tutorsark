<script setup lang="ts">
/**
 * WidgetSelectFilter
 *
 * A compact, reusable Select used inside widget card headers.
 * Accepts a list of options (id + name + optional status) and emits
 * the selected numeric id via v-model.
 *
 * Used by filterable widgets to render their independent per-card selector.
 */
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { computed } from 'vue';

export interface FilterOption {
    id:      number;
    name:    string;
    status?: string | null;
}

const props = defineProps<{
    options:      FilterOption[];
    modelValue:   number | null;
    placeholder?: string;
    width?:       string; // e.g. 'w-32', defaults to 'w-28'
}>();

const emit = defineEmits<{
    'update:modelValue': [value: number];
}>();

const selected = computed(() =>
    props.modelValue != null ? String(props.modelValue) : '',
);

const onChange = (val: unknown) => { if (val != null) emit('update:modelValue', Number(val)); };
</script>

<template>
    <Select :model-value="selected" @update:model-value="onChange">
        <SelectTrigger :class="['h-6 text-[11px]', width ?? 'w-28']">
            <SelectValue :placeholder="placeholder ?? 'Select'" />
        </SelectTrigger>
        <SelectContent>
            <SelectItem
                v-for="opt in options"
                :key="opt.id"
                :value="String(opt.id)"
                class="text-xs"
            >
                {{ opt.name }}<span
                    v-if="opt.status === 'active'"
                    class="ml-1 text-[10px] font-semibold text-green-600"
                > ●</span>
            </SelectItem>
        </SelectContent>
    </Select>
</template>
