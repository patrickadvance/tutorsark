<script setup lang="ts">
import StatCard from '@/components/dashboard/StatCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/pending-admissions-count';
import { index as applicationsHref } from '@/routes/school/admission-management/applications';
import { ClipboardList } from 'lucide-vue-next';

interface PendingCount {
    count:     number;
    pending:   number;
    in_review: number;
}

const { data, loading, error } = useWidget<PendingCount>(() => index.url());

const trend = () => {
    if (! data.value) return undefined;
    const parts: string[] = [];
    if (data.value.pending)   parts.push(`${data.value.pending} pending`);
    if (data.value.in_review) parts.push(`${data.value.in_review} in review`);
    return parts.length ? parts.join(' · ') : undefined;
};
</script>

<template>
    <StatCard
        label="Pending Admissions"
        :value="data?.count ?? null"
        :icon="ClipboardList"
        icon-color="text-orange-500"
        icon-bg="bg-orange-50 dark:bg-orange-950/40"
        :trend="trend()"
        :loading="loading"
        :error="error"
        :href="applicationsHref.url()"
    />
</template>
