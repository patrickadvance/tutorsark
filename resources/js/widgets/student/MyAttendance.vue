<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/my-attendance';
import { CalendarX2, CheckCircle2 } from 'lucide-vue-next';

interface AttendanceRecord {
    date:       string;
    status:     'present' | 'absent';
    is_late:    boolean;
    is_excused: boolean;
}

interface AttendanceSummary {
    total:   number;
    present: number;
    absent:  number;
    late:    number;
    rate:    number | null;
}

interface MyAttendance {
    summary: AttendanceSummary | null;
    records: AttendanceRecord[];
}

const { data, loading, error } = useWidget<MyAttendance>(() => index.url());

const rateColor = (rate: number | null) => {
    if (rate === null) return 'text-muted-foreground';
    if (rate >= 90)    return 'text-green-600 dark:text-green-400';
    if (rate >= 75)    return 'text-yellow-600 dark:text-yellow-400';
    return 'text-destructive';
};

const recentAbsences = (records: AttendanceRecord[]) =>
    records.filter(r => r.status === 'absent').slice(0, 5);
</script>

<template>
    <WidgetCard title="My Attendance (30 days)" :loading="loading" :error="error">
        <div v-if="!data?.summary" class="py-4 text-center text-sm text-muted-foreground">
            No enrollment found.
        </div>

        <template v-else>
            <!-- Summary row -->
            <div class="mb-4 grid grid-cols-4 gap-2 text-center">
                <div>
                    <p :class="['text-xl font-bold', rateColor(data.summary.rate)]">
                        {{ data.summary.rate !== null ? `${data.summary.rate}%` : '—' }}
                    </p>
                    <p class="text-xs text-muted-foreground">Rate</p>
                </div>
                <div>
                    <p class="text-xl font-bold text-green-600 dark:text-green-400">{{ data.summary.present }}</p>
                    <p class="text-xs text-muted-foreground">Present</p>
                </div>
                <div>
                    <p class="text-xl font-bold text-destructive">{{ data.summary.absent }}</p>
                    <p class="text-xs text-muted-foreground">Absent</p>
                </div>
                <div>
                    <p class="text-xl font-bold text-yellow-600 dark:text-yellow-400">{{ data.summary.late }}</p>
                    <p class="text-xs text-muted-foreground">Late</p>
                </div>
            </div>

            <!-- Recent absences -->
            <div v-if="recentAbsences(data.records).length">
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wider text-muted-foreground">Recent Absences</p>
                <div class="divide-y">
                    <div
                        v-for="rec in recentAbsences(data.records)"
                        :key="rec.date"
                        class="flex items-center gap-3 py-2 first:pt-0 last:pb-0"
                    >
                        <CalendarX2 class="h-4 w-4 shrink-0 text-destructive" />
                        <p class="flex-1 text-sm">{{ rec.date }}</p>
                        <span v-if="rec.is_excused" class="text-xs text-muted-foreground">Excused</span>
                    </div>
                </div>
            </div>

            <div v-else class="flex items-center gap-2 text-sm text-green-600 dark:text-green-400">
                <CheckCircle2 class="h-4 w-4" />
                No absences in the last 30 days.
            </div>
        </template>
    </WidgetCard>
</template>
