<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { useWidget } from '@/composables/useWidget';
import { index } from '@/routes/school/api/widgets/school-stats';
import { BookOpen, GraduationCap, LayoutGrid, Users } from 'lucide-vue-next';

interface SchoolStats {
    total_students:  number;
    total_staff:     number;
    total_classes:   number;
    active_sessions: number;
}

const { data, loading, error } = useWidget<SchoolStats>(() => index.url());

const stats = [
    { label: 'Students',        key: 'total_students'  as const, icon: GraduationCap, color: 'text-blue-500'   },
    { label: 'Staff',           key: 'total_staff'     as const, icon: Users,         color: 'text-green-500'  },
    { label: 'Classes',         key: 'total_classes'   as const, icon: LayoutGrid,    color: 'text-violet-500' },
    { label: 'Active Sessions', key: 'active_sessions' as const, icon: BookOpen,      color: 'text-orange-500' },
];
</script>

<template>
    <WidgetCard title="School Overview" :loading="loading" :error="error">
        <div class="grid grid-cols-2 gap-4">
            <div
                v-for="stat in stats"
                :key="stat.key"
                class="flex items-center gap-3 rounded-lg bg-muted/40 px-3 py-3"
            >
                <component :is="stat.icon" :class="['h-5 w-5 shrink-0', stat.color]" />
                <div>
                    <p class="text-xl font-bold leading-none">{{ data?.[stat.key] ?? '—' }}</p>
                    <p class="mt-0.5 text-xs text-muted-foreground">{{ stat.label }}</p>
                </div>
            </div>
        </div>
    </WidgetCard>
</template>
