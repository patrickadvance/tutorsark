<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/my-results';
import { Badge } from '@/components/ui/badge';
import { TrendingUp } from 'lucide-vue-next';

interface ResultItem {
    term:            string | null;
    class:           string | null;
    total_score:     string | null;
    average_score:   string | null;
    gpa:             string | null;
    class_position:  number | null;
    class_size:      number | null;
    subjects_passed: number | null;
    total_subjects:  number | null;
    is_promoted:     boolean | null;
    published_at:    string | null;
}

interface MyResults {
    results: ResultItem[];
}

const { data, loading, error } = useWidget<MyResults>(() => index.url());
</script>

<template>
    <WidgetCard title="My Results" :loading="loading" :error="error">
        <div v-if="!data?.results.length" class="py-4 text-center text-sm text-muted-foreground">
            No published results yet.
        </div>

        <div v-else class="space-y-3">
            <div
                v-for="(result, i) in data?.results"
                :key="i"
                class="rounded-lg border bg-muted/20 p-3"
            >
                <div class="mb-2 flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold">{{ result.term }}</p>
                        <p class="text-xs text-muted-foreground">{{ result.class }}</p>
                    </div>
                    <Badge :variant="result.is_promoted ? 'default' : 'destructive'" class="shrink-0 text-xs">
                        {{ result.is_promoted ? 'Promoted' : 'Not Promoted' }}
                    </Badge>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center">
                    <div>
                        <p class="text-base font-bold">{{ result.average_score ?? '—' }}</p>
                        <p class="text-xs text-muted-foreground">Average</p>
                    </div>
                    <div>
                        <p class="text-base font-bold">{{ result.gpa ?? '—' }}</p>
                        <p class="text-xs text-muted-foreground">GPA</p>
                    </div>
                    <div class="flex flex-col items-center">
                        <p class="flex items-center gap-0.5 text-base font-bold">
                            <TrendingUp class="h-3.5 w-3.5 text-primary" />
                            {{ result.class_position ?? '—' }}<span class="text-xs font-normal text-muted-foreground">/{{ result.class_size }}</span>
                        </p>
                        <p class="text-xs text-muted-foreground">Position</p>
                    </div>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
