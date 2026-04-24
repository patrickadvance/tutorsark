<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import WidgetSelectFilter from '@/components/dashboard/WidgetSelectFilter.vue';
import { useWidget } from '@/composables/useWidget';
import { useLocalWidgetFilter } from '@/composables/useWidgetContext';
import { index } from '@/routes/school/api/widgets/fee-overview';
import { index as feeInvoicesHref } from '@/routes/school/fees-management/fee-invoices';
import { Badge } from '@/components/ui/badge';
import { watch } from 'vue';

interface FeeOverview {
    total:        number;
    paid:         number;
    partial:      number;
    pending:      number;
    paid_percent: number;
}

const { sessions, localSessionId, setLocalSession } = useLocalWidgetFilter();
const { data, loading, error, refresh } = useWidget<FeeOverview>(
    () => index.url({ query: { session_id: localSessionId.value ?? undefined } }),
);
watch(localSessionId, refresh);
</script>

<template>
    <WidgetCard title="Fee Overview" :loading="loading" :error="error" :href="feeInvoicesHref.url()">
        <template #filter>
            <WidgetSelectFilter
                :options="sessions"
                :model-value="localSessionId"
                @update:model-value="setLocalSession"
                placeholder="All sessions"
                width="w-32"
            />
        </template>
        <div class="space-y-3">
            <!-- Progress bar -->
            <div>
                <div class="mb-1 flex items-center justify-between text-xs text-muted-foreground">
                    <span>Collection rate</span>
                    <span class="font-medium text-foreground">{{ data?.paid_percent ?? 0 }}%</span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full bg-green-500 transition-all duration-500"
                        :style="{ width: `${data?.paid_percent ?? 0}%` }"
                    />
                </div>
            </div>

            <!-- Counts -->
            <div class="grid grid-cols-3 gap-2 pt-1">
                <div class="text-center">
                    <p class="text-lg font-bold text-green-600">{{ data?.paid ?? '—' }}</p>
                    <Badge variant="outline" class="text-xs">Paid</Badge>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-yellow-600">{{ data?.partial ?? '—' }}</p>
                    <Badge variant="outline" class="text-xs">Partial</Badge>
                </div>
                <div class="text-center">
                    <p class="text-lg font-bold text-destructive">{{ data?.pending ?? '—' }}</p>
                    <Badge variant="outline" class="text-xs">Pending</Badge>
                </div>
            </div>

            <p class="text-xs text-muted-foreground">Total invoices: {{ data?.total ?? '—' }}</p>
        </div>
    </WidgetCard>
</template>
