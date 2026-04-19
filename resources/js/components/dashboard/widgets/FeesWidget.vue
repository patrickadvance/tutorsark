<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref({ pending: 0, partial: 0, paid: 0, cancelled: 0 });

onMounted(async () => {
    try {
        const { data: res } = await axios.get('/api/admin/dashboard/fees');
        data.value = res;
    } catch {
        error.value = 'Failed to load fee data.';
    } finally {
        loading.value = false;
    }
});

const stats = computed(() => [
    { label: 'Pending',   value: data.value.pending,   dot: 'bg-yellow-500', text: 'text-yellow-600 dark:text-yellow-400' },
    { label: 'Partial',   value: data.value.partial,   dot: 'bg-blue-500',   text: 'text-blue-600 dark:text-blue-400'     },
    { label: 'Paid',      value: data.value.paid,      dot: 'bg-green-500',  text: 'text-green-600 dark:text-green-400'   },
    { label: 'Cancelled', value: data.value.cancelled, dot: 'bg-slate-400',  text: 'text-slate-500 dark:text-slate-400'   },
]);

const total = computed(() =>
    data.value.pending + data.value.partial + data.value.paid + data.value.cancelled,
);

const paidRate = computed(() =>
    total.value > 0 ? Math.round((data.value.paid / total.value) * 100) : 0,
);
</script>

<template>
    <WidgetCard title="Fee Invoices" :loading="loading" :error="error">
        <!-- Paid rate headline -->
        <div class="mb-4 flex items-end justify-between">
            <div>
                <span class="text-3xl font-bold">{{ paidRate }}%</span>
                <span class="ml-1 text-xs text-muted-foreground">paid</span>
            </div>
            <span class="text-xs text-muted-foreground">{{ total }} total</span>
        </div>

        <div class="space-y-3">
            <div
                v-for="stat in stats"
                :key="stat.label"
                class="flex items-center justify-between"
            >
                <div class="flex items-center gap-2">
                    <span :class="['h-2 w-2 rounded-full', stat.dot]" />
                    <span class="text-sm text-muted-foreground">{{ stat.label }}</span>
                </div>
                <span :class="['text-sm font-bold tabular-nums', stat.text]">{{ stat.value }}</span>
            </div>
        </div>

        <div class="mt-5 border-t pt-4">
            <Link
                href="/fees-management/fee-invoices"
                class="text-xs font-medium text-primary hover:underline"
            >
                View all invoices →
            </Link>
        </div>
    </WidgetCard>
</template>
