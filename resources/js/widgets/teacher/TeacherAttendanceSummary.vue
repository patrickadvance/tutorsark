<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/teacher-attendance-summary';
import { Users } from 'lucide-vue-next';

interface ClassSummary {
    class:   string;
    present: number;
    absent:  number;
    total:   number;
    rate:    number | null;
}

interface TeacherAttendanceSummary {
    date:    string;
    classes: ClassSummary[];
}

const { data, loading, error } = useWidget<TeacherAttendanceSummary>(() => index.url());

const rateColor = (rate: number | null) => {
    if (rate === null) return 'text-muted-foreground';
    if (rate >= 90)    return 'text-green-600 dark:text-green-400';
    if (rate >= 75)    return 'text-yellow-600 dark:text-yellow-400';
    return 'text-destructive';
};
</script>

<template>
    <WidgetCard title="Today's Attendance" :loading="loading" :error="error">
        <div v-if="data" class="mb-3 text-xs text-muted-foreground">
            {{ data.date }}
        </div>

        <div v-if="!data?.classes.length" class="py-4 text-center text-sm text-muted-foreground">
            No classes assigned yet.
        </div>

        <div v-else class="divide-y">
            <div
                v-for="cls in data?.classes"
                :key="cls.class"
                class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0"
            >
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-primary/10">
                    <Users class="h-4 w-4 text-primary" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ cls.class }}</p>
                    <p class="text-xs text-muted-foreground">
                        {{ cls.present }} present · {{ cls.absent }} absent
                        <template v-if="cls.total === 0"> · No records yet</template>
                    </p>
                </div>
                <span
                    v-if="cls.total > 0"
                    :class="['text-sm font-semibold tabular-nums', rateColor(cls.rate)]"
                >
                    {{ cls.rate }}%
                </span>
                <span v-else class="text-xs text-muted-foreground">—</span>
            </div>
        </div>
    </WidgetCard>
</template>
