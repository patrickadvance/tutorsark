<script setup lang="ts">
import StatCard from '@/components/dashboard/StatCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/staff-count';
import { index as staffHref } from '@/routes/school/staff-management/staff';
import { Users } from 'lucide-vue-next';

const { data, loading, error } = useWidget<{ count: number }>(() => index.url());
</script>

<template>
    <StatCard
        label="Staff Members"
        :value="data?.count ?? null"
        :icon="Users"
        icon-color="text-green-500"
        icon-bg="bg-green-50 dark:bg-green-950/40"
        :loading="loading"
        :error="error"
        :href="staffHref.url()"
    />
</template>
