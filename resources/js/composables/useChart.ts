import { onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue';
import {
    Chart,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Filler,
    Tooltip,
    Legend,
    type ChartConfiguration,
    type ChartType,
} from 'chart.js';

// Register only what we use — keeps bundle small.
Chart.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Filler,
    Tooltip,
    Legend,
);

/**
 * Mounts a Chart.js chart on a <canvas> ref and destroys it on unmount.
 * Re-renders whenever `config` changes.
 *
 * Usage:
 *   const canvas = ref<HTMLCanvasElement | null>(null);
 *   useChart(canvas, computed(() => ({ type: 'line', data: ..., options: ... })));
 */
export const useChart = <T extends ChartType>(
    canvas:      Ref<HTMLCanvasElement | null>,
    getConfig:   () => ChartConfiguration<T>,
) => {
    let chart: Chart | null = null;

    const mount = () => {
        if (! canvas.value) return;
        chart?.destroy();
        chart = new Chart(canvas.value, getConfig() as ChartConfiguration);
    };

    const update = () => {
        if (! chart) { mount(); return; }
        const cfg = getConfig();
        chart.data    = cfg.data as typeof chart.data;
        chart.options = cfg.options as typeof chart.options;
        chart.update();
    };

    onMounted(mount);
    onBeforeUnmount(() => chart?.destroy());

    return { update };
};
