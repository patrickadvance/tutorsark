<script setup lang="ts">
import StatCard from '@/components/dashboard/StatCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/student-count';
import { index as studentsHref } from '@/routes/school/student-management/students';
import { GraduationCap } from 'lucide-vue-next';

const { data, loading, error } = useWidget<{ count: number }>(() => index.url());
</script>

<template>
    <StatCard
        label="Total Students"
        :value="data?.count ?? null"
        :icon="GraduationCap"
        icon-color="text-blue-500"
        icon-bg="bg-blue-50 dark:bg-blue-950/40"
        :loading="loading"
        :error="error"
        :href="studentsHref.url()"
    />
</template>
