<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref({ pending: 0, in_review: 0, approved: 0, rejected: 0, enrolled: 0 });

onMounted(async () => {
    try {
        const { data: res } = await axios.get('/api/admin/dashboard/admissions');
        data.value = res;
    } catch {
        error.value = 'Failed to load admissions data.';
    } finally {
        loading.value = false;
    }
});

const stats = computed(() => [
    { label: 'Pending',   value: data.value.pending,   dot: 'bg-yellow-500', text: 'text-yellow-600 dark:text-yellow-400' },
    { label: 'In Review', value: data.value.in_review, dot: 'bg-blue-500',   text: 'text-blue-600 dark:text-blue-400'     },
    { label: 'Approved',  value: data.value.approved,  dot: 'bg-green-500',  text: 'text-green-600 dark:text-green-400'   },
    { label: 'Rejected',  value: data.value.rejected,  dot: 'bg-red-500',    text: 'text-red-600 dark:text-red-400'       },
    { label: 'Enrolled',  value: data.value.enrolled,  dot: 'bg-primary',    text: 'text-primary'                         },
]);
</script>

<template>
    <WidgetCard title="Admissions" :loading="loading" :error="error">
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
                href="/admission-management/applications"
                class="text-xs font-medium text-primary hover:underline"
            >
                View all applications →
            </Link>
        </div>
    </WidgetCard>
</template>
