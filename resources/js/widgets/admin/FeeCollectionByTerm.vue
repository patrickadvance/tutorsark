<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import WidgetSelectFilter from '@/components/dashboard/WidgetSelectFilter.vue';
import { useWidget } from '@/composables/useWidget';
import { useLocalWidgetFilter } from '@/composables/useWidgetContext';
import { index } from '@/routes/school/api/widgets/fee-collection-by-term';
import { Badge } from '@/components/ui/badge';
import { watch } from 'vue';

interface StatusItem {
    status:  string;
    label:   string;
    count:   number;
    variant: string;
}

interface FeeCollectionByTerm {
    statuses: StatusItem[];
    total:    number;
}

const { localTerms, localTermId, setLocalTerm } = useLocalWidgetFilter();
const { data, loading, error, refresh } = useWidget<FeeCollectionByTerm>(
    () => index.url({ query: { term_id: localTermId.value ?? undefined } }),
);
watch(localTermId, refresh);
</script>

<template>
    <WidgetCard title="Fee Collection" :loading="loading" :error="error">
        <template #filter>
            <WidgetSelectFilter
                :options="localTerms"
                :model-value="localTermId"
                @update:model-value="setLocalTerm"
                placeholder="All terms"
                width="w-24"
            />
        </template>
        <div class="space-y-2">
            <p class="text-xs text-muted-foreground">
                {{ data?.total ?? 0 }} invoice{{ (data?.total ?? 0) !== 1 ? 's' : '' }}
            </p>

            <div class="grid grid-cols-2 gap-2 pt-1">
                <div
                    v-for="item in data?.statuses ?? []"
                    :key="item.status"
                    class="rounded-md border border-border bg-muted/40 p-2 text-center"
                >
                    <p class="text-lg font-bold">{{ item.count }}</p>
                    <Badge :variant="(item.variant as any)" class="mt-0.5 text-xs">{{ item.label }}</Badge>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
