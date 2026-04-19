<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { Award, BookOpen } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

interface ResultItem {
    term: string | null;
    average_score: number;
    class_position: number | null;
    class_size: number | null;
    subjects_passed: number | null;
    total_subjects: number | null;
}

const loading = ref(true);
const error   = ref<string | null>(null);
const results = ref<ResultItem[]>([]);

onMounted(async () => {
    try {
        const { data } = await axios.get<ResultItem[]>('/api/student/dashboard/my-results');
        results.value = data;
    } catch {
        error.value = 'Failed to load results.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <WidgetCard title="My Results" :loading="loading" :error="error">
        <template v-if="results.length > 0">
            <div class="space-y-2.5">
                <div
                    v-for="(result, i) in results"
                    :key="i"
                    class="rounded-lg border p-3"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10">
                                <Award class="h-4 w-4 text-primary" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold leading-none">{{ result.term ?? 'Term' }}</p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{ result.subjects_passed }}/{{ result.total_subjects }} subjects passed
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-purple-700 dark:text-purple-300">
                                {{ result.average_score.toFixed(1) }}%
                            </p>
                            <p v-if="result.class_position" class="text-xs text-muted-foreground">
                                {{ result.class_position }}<sup>{{ result.class_position === 1 ? 'st' : result.class_position === 2 ? 'nd' : result.class_position === 3 ? 'rd' : 'th' }}</sup>
                                / {{ result.class_size }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template v-else-if="!loading && !error">
            <div class="flex flex-col items-center gap-2 py-4 text-center text-muted-foreground">
                <BookOpen class="h-8 w-8 opacity-40" />
                <p class="text-sm">No published results yet.</p>
            </div>
        </template>
    </WidgetCard>
</template>
