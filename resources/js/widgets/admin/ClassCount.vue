<script setup lang="ts">
import StatCard from '@/components/dashboard/StatCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/class-count';
import { index as classesHref } from '@/routes/school/class-management/academic-classes';
import { LayoutGrid } from 'lucide-vue-next';

const { data, loading, error } = useWidget<{ count: number }>(() => index.url());
</script>

<template>
    <StatCard
        label="Classes"
        :value="data?.count ?? null"
        :icon="LayoutGrid"
        icon-color="text-violet-500"
        icon-bg="bg-violet-50 dark:bg-violet-950/40"
        :loading="loading"
        :error="error"
        :href="classesHref.url()"
    />
</template>
