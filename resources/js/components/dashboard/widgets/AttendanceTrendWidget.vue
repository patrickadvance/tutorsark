<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { Chart, registerables } from 'chart.js';
import { onBeforeUnmount, onMounted, ref } from 'vue';

Chart.register(...registerables);

type TrendRow = { date: string; present: number; absent: number; late: number };

const loading   = ref(true);
const error     = ref<string | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function buildChart(rows: TrendRow[]) {
    if (!canvasRef.value) return;

    const isDark     = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? 'rgba(255,255,255,0.55)' : 'rgba(0,0,0,0.55)';

    chart = new Chart(canvasRef.value, {
        type: 'line',
        data: {
            labels: rows.map(r => r.date),
            datasets: [
                {
                    label: 'Present',
                    data: rows.map(r => r.present),
                    borderColor: 'rgba(34,197,94,0.9)',
                    backgroundColor: 'rgba(34,197,94,0.1)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.35,
                    fill: true,
                },
                {
                    label: 'Absent',
                    data: rows.map(r => r.absent),
                    borderColor: 'rgba(239,68,68,0.9)',
                    backgroundColor: 'rgba(239,68,68,0.06)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.35,
                    fill: true,
                },
                {
                    label: 'Late',
                    data: rows.map(r => r.late),
                    borderColor: 'rgba(234,179,8,0.9)',
                    backgroundColor: 'rgba(234,179,8,0.06)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.35,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        color: labelColor,
                        boxWidth: 10,
                        pointStyle: 'circle',
                        usePointStyle: true,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: labelColor },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: { color: labelColor },
                },
            },
        },
    });
}

onMounted(async () => {
    try {
        const { data: res } = await axios.get<TrendRow[]>(
            '/api/admin/dashboard/attendance-trend',
        );
        buildChart(res);
    } catch {
        error.value = 'Failed to load attendance trend.';
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    chart?.destroy();
});
</script>

<template>
    <WidgetCard title="Attendance Trend (7 Days)" :loading="loading" :error="error">
        <div class="h-56">
            <canvas ref="canvasRef" />
        </div>
    </WidgetCard>
</template>
