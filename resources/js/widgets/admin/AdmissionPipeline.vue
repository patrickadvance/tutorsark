<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import WidgetSelectFilter from '@/components/dashboard/WidgetSelectFilter.vue';
import { useWidget } from '@/composables/useWidget';
import { useLocalWidgetFilter } from '@/composables/useWidgetContext';
import { index } from '@/routes/school/api/widgets/admission-pipeline';
import { index as applicationsHref } from '@/routes/school/admission-management/applications';
import { Badge } from '@/components/ui/badge';
import { watch } from 'vue';

interface PipelineItem {
    status:  string;
    label:   string;
    count:   number;
    variant: string;
}

interface AdmissionPipeline {
    pipeline: PipelineItem[];
    total:    number;
}

const { sessions, localSessionId, setLocalSession } = useLocalWidgetFilter();
const { data, loading, error, refresh } = useWidget<AdmissionPipeline>(
    () => index.url({ query: { session_id: localSessionId.value ?? undefined } }),
);
watch(localSessionId, refresh);
</script>

<template>
    <WidgetCard title="Admission Pipeline" :loading="loading" :error="error" :href="applicationsHref.url()">
        <template #filter>
            <WidgetSelectFilter
                :options="sessions"
                :model-value="localSessionId"
                @update:model-value="setLocalSession"
                placeholder="All sessions"
                width="w-32"
            />
        </template>
        <div class="space-y-2">
            <p class="text-xs text-muted-foreground">
                {{ data?.total ?? 0 }} total application{{ (data?.total ?? 0) !== 1 ? 's' : '' }}
            </p>

            <div class="space-y-1.5">
                <div
                    v-for="item in data?.pipeline ?? []"
                    :key="item.status"
                    class="flex items-center justify-between"
                >
                    <span class="text-sm text-muted-foreground">{{ item.label }}</span>
                    <Badge :variant="(item.variant as any)" class="min-w-8 justify-center">
                        {{ item.count }}
                    </Badge>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
