<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { Link } from '@inertiajs/vue3';
import axios from 'axios';
import { GraduationCap, Users } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

interface Ward {
    uuid: string;
    name: string | null;
    class: string | null;
}

const loading = ref(true);
const error   = ref<string | null>(null);
const wards   = ref<Ward[]>([]);

onMounted(async () => {
    try {
        const { data } = await axios.get<Ward[]>('/api/guardian/dashboard/my-wards');
        wards.value = data;
    } catch {
        error.value = 'Failed to load wards.';
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <WidgetCard title="My Wards" :loading="loading" :error="error">
        <template v-if="wards.length > 0">
            <!-- Count summary -->
            <div class="mb-3 flex items-center gap-2 rounded-lg bg-primary/10 px-3 py-2">
                <Users class="h-4 w-4 text-primary" />
                <span class="text-sm font-bold text-orange-700 dark:text-orange-300">{{ wards.length }}</span>
                <span class="text-xs text-muted-foreground">enrolled {{ wards.length === 1 ? 'ward' : 'wards' }}</span>
            </div>

            <!-- Ward list -->
            <div class="space-y-2">
                <Link
                    v-for="ward in wards"
                    :key="ward.uuid"
                    href="/student-management/students"
                    class="group flex items-center gap-3 rounded-lg border p-2.5 transition-all hover:border-primary/40 hover:bg-primary/5"
                >
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/15">
                        <GraduationCap class="h-4 w-4 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ ward.name ?? 'Unknown' }}</p>
                        <p class="text-xs text-muted-foreground">{{ ward.class ?? 'No class assigned' }}</p>
                    </div>
                </Link>
            </div>
        </template>

        <template v-else-if="!loading && !error">
            <div class="flex flex-col items-center gap-2 py-4 text-center text-muted-foreground">
                <Users class="h-8 w-8 opacity-40" />
                <p class="text-sm">No wards linked to your account.</p>
            </div>
        </template>
    </WidgetCard>
</template>
