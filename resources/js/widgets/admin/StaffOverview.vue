<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/staff-overview';
import { index as staffHref } from '@/routes/school/staff-management/staff';

interface ByType {
    type:  string;
    label: string;
    count: number;
}

interface StaffOverview {
    total:    number;
    active:   number;
    inactive: number;
    by_type:  ByType[];
}

const { data, loading, error } = useWidget<StaffOverview>(() => index.url());
</script>

<template>
    <WidgetCard title="Staff Overview" :loading="loading" :error="error" :href="staffHref.url()">
        <div class="space-y-3">
            <!-- Top-level counts -->
            <div class="grid grid-cols-3 gap-2 text-center">
                <div>
                    <p class="text-xl font-bold">{{ data?.total ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Total</p>
                </div>
                <div>
                    <p class="text-xl font-bold text-green-600">{{ data?.active ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Active</p>
                </div>
                <div>
                    <p class="text-xl font-bold text-muted-foreground">{{ data?.inactive ?? '—' }}</p>
                    <p class="text-xs text-muted-foreground">Inactive</p>
                </div>
            </div>

            <!-- Breakdown by type -->
            <div v-if="data?.by_type?.length" class="space-y-1 border-t border-border pt-2">
                <div
                    v-for="t in data.by_type"
                    :key="t.type"
                    class="flex items-center justify-between text-sm"
                >
                    <span class="text-muted-foreground">{{ t.label }}</span>
                    <span class="font-medium">{{ t.count }}</span>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
