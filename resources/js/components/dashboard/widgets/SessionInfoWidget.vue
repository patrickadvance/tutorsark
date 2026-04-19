<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import axios from 'axios';
import { BookOpen, Calendar } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

const props = withDefaults(defineProps<{ endpoint?: string }>(), {
    endpoint: '/api/admin/dashboard/session-info',
});

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref<{
    session_name: string;
    session_year: string;
    session_code: string;
    term_name: string | null;
    term_start: string | null;
    term_end: string | null;
    term_status: string | null;
} | null>(null);

onMounted(async () => {
    try {
        const { data: res } = await axios.get(props.endpoint);
        data.value = res;
    } catch {
        error.value = 'Failed to load session info.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <WidgetCard title="Academic Session" :loading="loading" :error="error">
        <template v-if="data">
            <div class="space-y-3">
                <!-- Session block -->
                <div class="flex items-center gap-3 rounded-lg bg-primary/10 p-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/20">
                        <BookOpen class="h-4 w-4 text-primary" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Current Session</p>
                        <p class="text-sm font-bold leading-snug">{{ data.session_name }}</p>
                        <p class="text-xs text-muted-foreground">Code: {{ data.session_code }}</p>
                    </div>
                </div>

                <!-- Term block -->
                <div v-if="data.term_name" class="flex items-start gap-3 rounded-lg border p-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-muted">
                        <Calendar class="h-4 w-4 text-muted-foreground" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-muted-foreground">Active Term</p>
                        <p class="text-sm font-bold leading-snug">{{ data.term_name }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ data.term_start }} – {{ data.term_end }}
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-green-500/15 px-2 py-0.5 text-xs font-medium capitalize text-green-700 dark:text-green-400">
                        {{ data.term_status }}
                    </span>
                </div>

                <div v-else class="rounded-lg border p-3 text-center text-sm text-muted-foreground">
                    No active term at the moment
                </div>
            </div>
        </template>

        <template v-else-if="!loading && !error">
            <p class="text-sm text-muted-foreground">No active session found.</p>
        </template>
    </WidgetCard>
</template>
