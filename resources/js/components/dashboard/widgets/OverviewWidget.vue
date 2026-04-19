<script setup lang="ts">
import WidgetCard from '@/components/dashboard/WidgetCard.vue';
import { BookOpen, GraduationCap, Heart, School, UserCheck, Users } from 'lucide-vue-next';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

const loading = ref(true);
const error   = ref<string | null>(null);
const data    = ref({ students: 0, staff: 0, classes: 0, subjects: 0, guardians: 0, users: 0 });

onMounted(async () => {
    try {
        const { data: res } = await axios.get('/api/admin/dashboard/overview');
        data.value = res;
    } catch {
        error.value = 'Failed to load overview data.';
    } finally {
        loading.value = false;
    }
});

const stats = computed(() => [
    {
        label:  'Students',
        value:  data.value.students,
        icon:   GraduationCap,
        color:  'text-primary',
        bg:     'bg-primary/10',
        border: 'border-primary/20',
        glow:   'from-primary/10 to-transparent',
    },
    {
        label:  'Staff',
        value:  data.value.staff,
        icon:   UserCheck,
        color:  'text-emerald-600 dark:text-emerald-400',
        bg:     'bg-emerald-500/10',
        border: 'border-emerald-500/20',
        glow:   'from-emerald-500/10 to-transparent',
    },
    {
        label:  'Guardians',
        value:  data.value.guardians,
        icon:   Heart,
        color:  'text-rose-600 dark:text-rose-400',
        bg:     'bg-rose-500/10',
        border: 'border-rose-500/20',
        glow:   'from-rose-500/10 to-transparent',
    },
    {
        label:  'Users',
        value:  data.value.users,
        icon:   Users,
        color:  'text-sky-600 dark:text-sky-400',
        bg:     'bg-sky-500/10',
        border: 'border-sky-500/20',
        glow:   'from-sky-500/10 to-transparent',
    },
    {
        label:  'Classes',
        value:  data.value.classes,
        icon:   School,
        color:  'text-violet-600 dark:text-violet-400',
        bg:     'bg-violet-500/10',
        border: 'border-violet-500/20',
        glow:   'from-violet-500/10 to-transparent',
    },
    {
        label:  'Subjects',
        value:  data.value.subjects,
        icon:   BookOpen,
        color:  'text-orange-600 dark:text-orange-400',
        bg:     'bg-orange-500/10',
        border: 'border-orange-500/20',
        glow:   'from-orange-500/10 to-transparent',
    },
]);
</script>

<template>
    <WidgetCard title="School Overview" :loading="loading" :error="error">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <div
                v-for="stat in stats"
                :key="stat.label"
                :class="['relative overflow-hidden rounded-xl border bg-linear-to-br p-4', stat.border, stat.glow]"
            >
                <div class="flex items-center gap-3">
                    <!-- Big icon column -->
                    <div :class="['flex h-12 w-12 shrink-0 items-center justify-center rounded-xl', stat.bg]">
                        <component :is="stat.icon" :class="['h-6 w-6', stat.color]" />
                    </div>
                    <!-- Value + label column -->
                    <div class="min-w-0">
                        <p :class="['text-2xl font-bold leading-none tracking-tight', stat.color]">
                            {{ stat.value.toLocaleString() }}
                        </p>
                        <p class="mt-1 truncate text-xs font-medium text-muted-foreground">{{ stat.label }}</p>
                    </div>
                </div>

                <!-- Decorative corner circle -->
                <div :class="['pointer-events-none absolute -right-4 -top-4 h-16 w-16 rounded-full opacity-20', stat.bg]" />
            </div>
        </div>
    </WidgetCard>
</template>
