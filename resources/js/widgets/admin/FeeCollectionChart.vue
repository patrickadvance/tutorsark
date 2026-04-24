<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';
import WidgetSelectFilter from '@/components/dashboard/WidgetSelectFilter.vue';
import { useWidget } from '@/composables/useWidget';
import { useChart } from '@/composables/useChart';
import { useLocalWidgetFilter } from '@/composables/useWidgetContext';
import { index } from '@/routes/school/api/widgets/fee-collection-by-term';
import { index as feeInvoicesHref } from '@/routes/school/fees-management/fee-invoices';
import { ref, watch } from 'vue';

interface StatusItem {
    status:  string;
    label:   string;
    count:   number;
    variant: string;
}

interface FeeData {
    statuses: StatusItem[];
    total:    number;
}

const STATUS_COLORS: Record<string, string> = {
    paid:      'rgb(34, 197, 94)',    // green-500
    partial:   'rgb(234, 179,  8)',   // yellow-500
    pending:   'rgb(249, 115, 22)',   // orange-500
    cancelled: 'rgb(107, 114, 128)', // gray-500
};

const { localTerms, localTermId, setLocalTerm } = useLocalWidgetFilter();

const { data, loading, error, refresh } = useWidget<FeeData>(
    () => index.url({ query: { term_id: localTermId.value ?? undefined } }),
);
watch(localTermId, refresh);

const canvas = ref<HTMLCanvasElement | null>(null);

const { update } = useChart(canvas, () => {
    const items = data.value?.statuses ?? [];
    return {
        type: 'bar',
        data: {
            labels:   items.map(s => s.label),
            datasets: [{
                label:           'Invoices',
                data:            items.map(s => s.count),
                backgroundColor: items.map(s => STATUS_COLORS[s.status] ?? 'rgb(107,114,128)'),
                borderRadius:    4,
                borderSkipped:   false,
            }],
        },
        options: {
            responsive:          true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { title: (i) => i[0].label } },
            },
            scales: {
                x: { ticks: { font: { size: 11 } }, grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } },
            },
        },
    };
});

watch(data, update);
</script>

<template>
    <Card>
        <CardHeader class="pb-2">
            <div class="flex min-w-0 items-center justify-between gap-2">
                <Link :href="feeInvoicesHref.url()" class="group flex min-w-0 items-center gap-1">
                    <CardTitle class="min-w-0 truncate text-xs font-semibold uppercase tracking-wider text-muted-foreground transition-colors group-hover:text-foreground">
                        Fee Collection
                    </CardTitle>
                    <ArrowUpRight class="size-3 shrink-0 text-muted-foreground/40 transition-colors group-hover:text-muted-foreground" />
                </Link>
                <WidgetSelectFilter
                    :options="localTerms"
                    :model-value="localTermId"
                    placeholder="All terms"
                    width="w-24"
                    @update:model-value="setLocalTerm"
                />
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
