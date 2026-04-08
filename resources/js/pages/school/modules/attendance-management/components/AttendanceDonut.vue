<template>
    <canvas ref="canvasRef" />
</template>

<script setup lang="ts">
import {
    ArcElement,
    Chart,
    DoughnutController,
    Legend,
    Tooltip,
} from 'chart.js';
import { onMounted, onUnmounted, watch } from 'vue';
import { ref } from 'vue';

Chart.register(ArcElement, DoughnutController, Legend, Tooltip);

const props = defineProps<{
    present: number;
    absent:  number;
    late:    number;
    excused: number;
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

const buildChart = () => {
    if (!canvasRef.value) return;

    chart?.destroy();

    const total = props.present + props.absent + props.late + props.excused;

    chart = new Chart(canvasRef.value, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Late', 'Excused'],
            datasets: [
                {
                    data: [props.present, props.absent, props.late, props.excused],
                    backgroundColor: ['#16a34a', '#dc2626', '#d97706', '#2563eb'],
                    hoverBackgroundColor: ['#15803d', '#b91c1c', '#b45309', '#1d4ed8'],
                    borderWidth: 2,
                    borderColor: 'transparent',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 10,
                        boxHeight: 10,
                        padding: 12,
                        font: { size: 11 },
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                            return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                        },
                    },
                },
            },
        },
        plugins: [
            {
                id: 'center-text',
                afterDraw(chart) {
                    const { ctx, chartArea } = chart;
                    if (!chartArea) return;
                    const cx = (chartArea.left + chartArea.right) / 2;
                    const cy = (chartArea.top + chartArea.bottom) / 2;
                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillStyle = '#6b7280';
                    ctx.font = '11px sans-serif';
                    ctx.fillText('Total', cx, cy - 9);
                    ctx.fillStyle = '#111827';
                    ctx.font = 'bold 20px sans-serif';
                    ctx.fillText(String(total), cx, cy + 8);
                    ctx.restore();
                },
            },
        ],
    });
};

onMounted(buildChart);
onUnmounted(() => chart?.destroy());

watch(() => [props.present, props.absent, props.late, props.excused], buildChart);
</script>
