<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { AlertCircle, CheckCircle2, Clock, XCircle } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref({ pending: 0, partial: 0, paid: 0, cancelled: 0 });

onMounted(async () => {
    try {
        const { data: res } = await axios.get('/api/guardian/dashboard/fee-summary');
        data.value = res;
    } catch {
        error.value = 'Failed to load fee summary.';
    } finally {
        loading.value = false;
    }
});

const total = computed(() =>
    data.value.pending + data.value.partial + data.value.paid + data.value.cancelled,
);

const paidRate = computed(() =>
    total.value > 0 ? Math.round((data.value.paid / total.value) * 100) : 0,
);

const stats = computed(() => [
    { label: 'Paid',      value: data.value.paid,      icon: CheckCircle2, color: 'text-green-600 dark:text-green-400',   bg: 'bg-green-500/10'  },
    { label: 'Partial',   value: data.value.partial,   icon: Clock,        color: 'text-blue-600 dark:text-blue-400',     bg: 'bg-blue-500/10'   },
    { label: 'Pending',   value: data.value.pending,   icon: AlertCircle,  color: 'text-yellow-600 dark:text-yellow-400', bg: 'bg-yellow-500/10' },
    { label: 'Cancelled', value: data.value.cancelled, icon: XCircle,      color: 'text-red-600 dark:text-red-400',       bg: 'bg-red-500/10'    },
]);
</script>

<template>
    <WidgetCard title="Fee Summary" :loading="loading" :error="error">
        <div class="mb-4 flex items-end justify-between">
            <div>
                <span class="text-3xl font-bold">{{ paidRate }}%</span>
                <span class="ml-1 text-xs text-muted-foreground">paid</span>
            </div>
            <span class="text-xs text-muted-foreground">{{ total }} total invoice{{ total !== 1 ? 's' : '' }}</span>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div
                v-for="stat in stats"
                :key="stat.label"
                :class="['flex items-center gap-2.5 rounded-lg p-2.5', stat.bg]"
            >
                <component :is="stat.icon" :class="['h-4 w-4 shrink-0', stat.color]" />
                <div>
                    <p class="text-sm font-bold leading-none">{{ stat.value }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ stat.label }}</p>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
