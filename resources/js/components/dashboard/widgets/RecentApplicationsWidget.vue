<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Badge } from '@/components/ui/badge';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

interface Application {
    uuid: string;
    name: string;
    status: string;
    created_at: string;
}

const loading       = ref(true);
const error         = ref<string | null>(null);
const applications  = ref<Application[]>([]);

onMounted(async () => {
    try {
        const { data } = await axios.get('/api/admin/dashboard/recent-applications');
        applications.value = data;
    } catch {
        error.value = 'Failed to load applications.';
    } finally {
        loading.value = false;
    }
});

const statusVariant = (status: string): 'default' | 'secondary' | 'destructive' | 'outline' => {
    const map: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
        pending:    'secondary',
        in_review:  'outline',
        approved:   'default',
        rejected:   'destructive',
        waitlisted: 'outline',
        enrolled:   'default',
    };
    return map[status] ?? 'outline';
};
</script>

<template>
    <WidgetCard title="Recent Applications" :loading="loading" :error="error">
        <div v-if="applications.length === 0" class="py-4 text-center text-sm text-muted-foreground">
            No applications yet.
        </div>

        <div v-else class="divide-y">
            <div
                v-for="app in applications"
                :key="app.uuid"
                class="flex items-center justify-between py-2.5 first:pt-0 last:pb-0"
            >
                <div>
                    <p class="text-sm font-medium leading-none">{{ app.name }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">{{ app.created_at }}</p>
                </div>
                <Badge :variant="statusVariant(app.status)" class="capitalize shrink-0">
                    {{ app.status.replace('_', ' ') }}
                </Badge>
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
