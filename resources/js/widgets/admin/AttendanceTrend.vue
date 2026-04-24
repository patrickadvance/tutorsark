<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';
import { useWidget } from '@/composables/useWidget';
import { useChart } from '@/composables/useChart';
import { index } from '@/routes/school/api/widgets/attendance-trend';
import { index as attendanceHref } from '@/routes/school/attendance-management/dashboard';
import { ref, watch } from 'vue';

interface TrendPoint {
    date:    string;
    label:   string;
    present: number;
    absent:  number;
    rate:    number | null;
}

interface AttendanceTrend {
    trend: TrendPoint[];
}

const { data, loading, error } = useWidget<AttendanceTrend>(() => index.url());

const canvas = ref<HTMLCanvasElement | null>(null);

// Chart colours — CSS vars would need getComputedStyle; use hard-coded values
// that work on both light and dark because chart.js doesn't read Tailwind vars.
const PRESENT_COLOR = 'rgb(34, 197, 94)';   // green-500
const ABSENT_COLOR  = 'rgba(239, 68, 68, 0.4)'; // red-400 muted

const { update } = useChart(canvas, () => {
    const points = data.value?.trend ?? [];
    return {
        type: 'line',
        data: {
            labels: points.map(p => p.label),
            datasets: [
                {
                    label:            'Present',
                    data:             points.map(p => p.present),
                    borderColor:      PRESENT_COLOR,
                    backgroundColor:  'rgba(34, 197, 94, 0.08)',
                    tension:          0.3,
                    fill:             true,
                    pointRadius:      3,
                    pointHoverRadius: 5,
                },
                {
                    label:            'Absent',
                    data:             points.map(p => p.absent),
                    borderColor:      ABSENT_COLOR,
                    backgroundColor:  'rgba(239, 68, 68, 0.05)',
                    tension:          0.3,
                    fill:             false,
                    pointRadius:      3,
                    pointHoverRadius: 5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
                tooltip: {
                    callbacks: {
                        afterBody: (items) => {
                            const i = items[0].dataIndex;
                            const rate = points[i]?.rate;
                            return rate != null ? [`Attendance: ${rate}%`] : [];
                        },
                    },
                },
            },
            scales: {
                x: { ticks: { font: { size: 10 } }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { font: { size: 10 } } },
            },
        },
    };
});

// Re-render chart whenever data arrives.
watch(data, update);
</script>

<template>
    <Card>
        <CardHeader class="pb-2">
            <div class="flex min-w-0 items-center justify-between gap-2">
                <CardTitle class="min-w-0 truncate text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                    Attendance Trend (14 days)
                </CardTitle>
                <Link :href="attendanceHref.url()" class="group flex items-center gap-0.5 text-xs text-muted-foreground/50 transition-colors hover:text-muted-foreground">
                    View <ArrowUpRight class="size-3" />
                </Link>
            </div>
        </CardHeader>
        <CardContent>
            <div v-if="loading" class="h-48 animate-pulse rounded-md bg-muted" />
            <div v-else-if="error" class="text-sm text-destructive">⚠ {{ error }}</div>
            <div v-else class="h-48">
                <canvas ref="canvas" />
            </div>
        </CardContent>
    </Card>
</template>
