<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { Chart, registerables } from 'chart.js';
import { onBeforeUnmount, onMounted, ref } from 'vue';

Chart.register(...registerables);

type ClassRow = { class: string; count: number };

const loading   = ref(true);
const error     = ref<string | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function buildChart(rows: ClassRow[]) {
    if (!canvasRef.value) return;

    const isDark     = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? 'rgba(255,255,255,0.55)' : 'rgba(0,0,0,0.55)';

    chart = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels: rows.map(r => r.class),
            datasets: [{
                label: 'Students',
                data: rows.map(r => r.count),
                backgroundColor: 'rgba(99,102,241,0.25)',
                borderColor: 'rgba(99,102,241,0.85)',
                borderWidth: 1.5,
                borderRadius: 4,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: { color: labelColor },
                },
                y: {
                    grid: { display: false },
                    ticks: { color: labelColor },
                },
            },
        },
    });
}

onMounted(async () => {
    try {
        const { data: res } = await axios.get<ClassRow[]>(
            '/api/admin/dashboard/enrollment-by-class',
        );
        buildChart(res);
    } catch {
        error.value = 'Failed to load enrollment data.';
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    chart?.destroy();
});
</script>

<template>
    <WidgetCard title="Enrollment by Class" :loading="loading" :error="error">
        <div class="h-72">
            <canvas ref="canvasRef" />
        </div>
    </WidgetCard>
</template>
