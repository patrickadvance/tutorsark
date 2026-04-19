<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { Chart, registerables } from 'chart.js';
import { onBeforeUnmount, onMounted, ref } from 'vue';

Chart.register(...registerables);

const loading   = ref(true);
const error     = ref<string | null>(null);
const canvasRef = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

function buildChart(rows: { label: string; total: number }[]) {
    if (!canvasRef.value) return;

    const isDark     = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? 'rgba(255,255,255,0.55)' : 'rgba(0,0,0,0.55)';

    chart = new Chart(canvasRef.value, {
        type: 'bar',
        data: {
            labels: rows.map(r => r.label),
            datasets: [{
                label: 'Amount Collected',
                data: rows.map(r => r.total),
                backgroundColor: 'rgba(99,102,241,0.2)',
                borderColor: 'rgba(99,102,241,0.85)',
                borderWidth: 2,
                borderRadius: 5,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ` ₦${Number(ctx.parsed.y).toLocaleString()}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: labelColor },
                },
                y: {
                    grid: { color: gridColor },
                    ticks: {
                        color: labelColor,
                        callback: val => `₦${Number(val).toLocaleString()}`,
                    },
                },
            },
        },
    });
}

onMounted(async () => {
    try {
        const { data: res } = await axios.get<{ label: string; total: number }[]>(
            '/api/admin/dashboard/fee-collection-chart',
        );
        buildChart(res);
    } catch {
        error.value = 'Failed to load fee chart.';
    } finally {
        loading.value = false;
    }
});

onBeforeUnmount(() => {
    chart?.destroy();
});
</script>

<template>
    <WidgetCard title="Fee Collection (Last 6 Months)" :loading="loading" :error="error">
        <div class="h-56">
            <canvas ref="canvasRef" />
        </div>
    </WidgetCard>
</template>
