<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/ward-attendance';
import { GraduationCap } from 'lucide-vue-next';

interface WardAttendance {
    name:    string | null;
    class:   string | null;
    present: number;
    absent:  number;
    total:   number;
    rate:    number | null;
}

interface WardAttendanceData {
    wards: WardAttendance[];
}

const { data, loading, error } = useWidget<WardAttendanceData>(() => index.url());

const rateColor = (rate: number | null) => {
    if (rate === null) return 'text-muted-foreground';
    if (rate >= 90)    return 'text-green-600 dark:text-green-400';
    if (rate >= 75)    return 'text-yellow-600 dark:text-yellow-400';
    return 'text-destructive';
};
</script>

<template>
    <WidgetCard title="Ward Attendance (30 days)" :loading="loading" :error="error">
        <div v-if="!data?.wards.length" class="py-4 text-center text-sm text-muted-foreground">
            No ward information available.
        </div>

        <div v-else class="divide-y">
            <div
                v-for="(ward, i) in data?.wards"
                :key="i"
                class="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
            >
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10">
                    <GraduationCap class="h-4 w-4 text-primary" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ ward.name }}</p>
                    <p class="text-xs text-muted-foreground">{{ ward.class }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ ward.present }} present · {{ ward.absent }} absent
                        <span v-if="ward.total === 0"> · No records</span>
                    </p>
                </div>
                <div class="text-right">
                    <p v-if="ward.total > 0" :class="['text-lg font-bold tabular-nums', rateColor(ward.rate)]">
                        {{ ward.rate }}%
                    </p>
                    <p v-else class="text-sm text-muted-foreground">—</p>
                    <p class="text-xs text-muted-foreground">rate</p>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
