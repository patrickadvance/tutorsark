<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/attendance-summary';
import { index as attendanceHref } from '@/routes/school/attendance-management/dashboard';
import { UserCheck, UserX } from 'lucide-vue-next';

interface AttendanceSummary {
    date:    string;
    present: number;
    absent:  number;
    total:   number;
    rate:    number;
}

const { data, loading, error } = useWidget<AttendanceSummary>(() => index.url());
</script>

<template>
    <WidgetCard title="Today's Attendance" :loading="loading" :error="error" :href="attendanceHref.url()">
        <div class="space-y-3">
            <div class="flex items-end justify-between">
                <div>
                    <p class="text-3xl font-bold">{{ data?.rate ?? '—' }}<span class="text-base font-normal text-muted-foreground">%</span></p>
                    <p class="text-xs text-muted-foreground">{{ data?.date }}</p>
                </div>
                <div class="flex gap-4">
                    <div class="flex items-center gap-1.5 text-sm">
                        <UserCheck class="h-4 w-4 text-green-500" />
                        <span class="font-semibold">{{ data?.present ?? '—' }}</span>
                        <span class="text-muted-foreground">present</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-sm">
                        <UserX class="h-4 w-4 text-destructive" />
                        <span class="font-semibold">{{ data?.absent ?? '—' }}</span>
                        <span class="text-muted-foreground">absent</span>
                    </div>
                </div>
            </div>

            <!-- Progress bar -->
            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-green-500 transition-all duration-500"
                    :style="{ width: `${data?.rate ?? 0}%` }"
                />
            </div>

            <p class="text-xs text-muted-foreground">{{ data?.total ?? 0 }} records today</p>
        </div>
    </WidgetCard>
</template>
