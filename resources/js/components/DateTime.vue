<script setup lang="ts">
import { computed } from 'vue';
import { useDateTime } from '@/composables/useDateTime';

interface Props {
    date: string | Date | null | undefined;
    format?: 'date' | 'datetime' | 'relative' | 'table' | 'detail';
    customFormat?: string;
}

const props = withDefaults(defineProps<Props>(), {
    format: 'date',
});

const { formatDate, formatDateTime, formatRelative, formatTableDate, formatDetailDateTime } = useDateTime();

const formattedDate = computed(() => {
    if (!props.date) return '-';

    switch (props.format) {
        case 'date':
            return props.customFormat ? formatDate(props.date, props.customFormat) : formatDate(props.date);
        case 'datetime':
            return props.customFormat ? formatDateTime(props.date, props.customFormat) : formatDateTime(props.date);
        case 'relative':
            return formatRelative(props.date);
        case 'table':
            return formatTableDate(props.date);
        case 'detail':
            return formatDetailDateTime(props.date);
        default:
            return formatDate(props.date);
    }
});
</script>

<template>
    <span>{{ formattedDate }}</span>
</template>
