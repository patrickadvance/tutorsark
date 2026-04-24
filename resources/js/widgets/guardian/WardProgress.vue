<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/ward-progress';
import { Badge } from '@/components/ui/badge';
import { GraduationCap, TrendingUp } from 'lucide-vue-next';

interface WardItem {
    name:            string | null;
    class:           string | null;
    term:            string | null;
    average_score:   string | null;
    gpa:             string | null;
    class_position:  number | null;
    class_size:      number | null;
    is_promoted:     boolean | null;
}

interface WardProgress {
    wards: WardItem[];
}

const { data, loading, error } = useWidget<WardProgress>(() => index.url());
</script>

<template>
    <WidgetCard title="Ward Academic Progress" :loading="loading" :error="error">
        <div v-if="!data?.wards.length" class="py-4 text-center text-sm text-muted-foreground">
            No ward information available.
        </div>

        <div v-else class="space-y-4">
            <div
                v-for="(ward, i) in data?.wards"
                :key="i"
                class="rounded-lg border bg-muted/20 p-3"
            >
                <div class="mb-3 flex items-center gap-2">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10">
                        <GraduationCap class="h-4 w-4 text-primary" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ ward.name }}</p>
                        <p class="text-xs text-muted-foreground">{{ ward.class }} · {{ ward.term }}</p>
                    </div>
                    <Badge v-if="ward.is_promoted !== null" :variant="ward.is_promoted ? 'default' : 'destructive'" class="shrink-0 text-xs">
                        {{ ward.is_promoted ? 'Promoted' : 'Not Promoted' }}
                    </Badge>
                </div>

                <div v-if="ward.average_score" class="grid grid-cols-3 gap-2 text-center">
                    <div>
                        <p class="text-base font-bold">{{ ward.average_score }}</p>
                        <p class="text-xs text-muted-foreground">Average</p>
                    </div>
                    <div>
                        <p class="text-base font-bold">{{ ward.gpa ?? '—' }}</p>
                        <p class="text-xs text-muted-foreground">GPA</p>
                    </div>
                    <div class="flex flex-col items-center">
                        <p class="flex items-center gap-0.5 text-base font-bold">
                            <TrendingUp class="h-3.5 w-3.5 text-primary" />
                            {{ ward.class_position ?? '—' }}<span class="text-xs font-normal text-muted-foreground">/{{ ward.class_size }}</span>
                        </p>
                        <p class="text-xs text-muted-foreground">Position</p>
                    </div>
                </div>
                <p v-else class="text-xs text-muted-foreground italic">No published results yet.</p>
            </div>
        </div>
    </WidgetCard>
</template>
