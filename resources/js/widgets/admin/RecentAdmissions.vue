<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import WidgetSelectFilter from '@/components/dashboard/WidgetSelectFilter.vue';
import { useWidget } from '@/composables/useWidget';
import { useLocalWidgetFilter } from '@/composables/useWidgetContext';
import { index } from '@/routes/school/api/widgets/recent-admissions';
import { index as admissionsHref } from '@/routes/school/admission-management/admissions';
import { watch } from 'vue';

interface RecentAdmission {
    admission_number: string;
    student_name:     string;
    class:            string;
    session:          string;
    status:           string | null;
    status_label:     string | null;
    admitted_at:      string | null;
}

interface RecentAdmissions {
    admissions: RecentAdmission[];
}

const { sessions, localSessionId, setLocalSession } = useLocalWidgetFilter();
const { data, loading, error, refresh } = useWidget<RecentAdmissions>(
    () => index.url({ query: { session_id: localSessionId.value ?? undefined } }),
);
watch(localSessionId, refresh);
</script>

<template>
    <WidgetCard title="Recent Admissions" :loading="loading" :error="error" :href="admissionsHref.url()">
        <template #filter>
            <WidgetSelectFilter
                :options="sessions"
                :model-value="localSessionId"
                @update:model-value="setLocalSession"
                placeholder="All sessions"
                width="w-32"
            />
        </template>
        <div v-if="!data?.admissions?.length" class="text-sm text-muted-foreground">
            No admissions found.
        </div>
        <ul v-else class="divide-y divide-border text-sm">
            <li
                v-for="a in data.admissions"
                :key="a.admission_number"
                class="flex items-start justify-between py-2"
            >
                <div>
                    <p class="font-medium leading-tight">{{ a.student_name }}</p>
                    <p class="text-xs text-muted-foreground">{{ a.admission_number }} &middot; {{ a.class }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-medium">{{ a.status_label }}</p>
                    <p class="text-xs text-muted-foreground">{{ a.admitted_at ?? '—' }}</p>
                </div>
            </li>
        </ul>
    </WidgetCard>
</template>
